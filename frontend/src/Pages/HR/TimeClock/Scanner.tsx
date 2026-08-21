import { useEffect, useRef, useState } from 'react';
import { AlertCircle, Camera, CheckCircle, LogIn, LogOut, MapPin, RefreshCw, RotateCcw, WifiOff } from 'lucide-react';
import axios from 'axios';

type ClockAction = 'in' | 'out';
type QueuedClock = { id: number } & Partial<ClockPayload>;
type ClockPayload = { action: ClockAction; photo: string; latitude?: number; longitude?: number; site_token?: string; offline: boolean; captured_at: string };

const DATABASE = 'kamelie-attendance';
const STORE = 'pending-clock-events';

function openQueue(): Promise<IDBDatabase> {
  return new Promise((resolve, reject) => {
    const request = indexedDB.open(DATABASE, 1);
    request.onupgradeneeded = () => request.result.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
}

async function queueClock(payload: ClockPayload) {
  const database = await openQueue();
  await new Promise<void>((resolve, reject) => {
    const transaction = database.transaction(STORE, 'readwrite');
    transaction.objectStore(STORE).add(payload);
    transaction.oncomplete = () => resolve();
    transaction.onerror = () => reject(transaction.error);
  });
  database.close();
}

async function syncQueuedClocks() {
  const database = await openQueue();
  const events = await new Promise<QueuedClock[]>((resolve, reject) => {
    const request = database.transaction(STORE, 'readonly').objectStore(STORE).getAll();
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
  });
  for (const event of events) {
    await axios.post('/attendance/clock', { ...event, action: event.action ?? 'in' });
    await new Promise<void>((resolve, reject) => {
      const transaction = database.transaction(STORE, 'readwrite');
      transaction.objectStore(STORE).delete(event.id);
      transaction.oncomplete = () => resolve();
      transaction.onerror = () => reject(transaction.error);
    });
  }
  database.close();
}

type ScannerStatus = 'loading' | 'ready' | 'preview' | 'sending' | 'success' | 'queued' | 'error';

export default function Scanner() {
  const videoRef = useRef<HTMLVideoElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const [location, setLocation] = useState<{ lat: number; lng: number } | null>(null);
  const [status, setStatus] = useState<ScannerStatus>('loading');
  const [message, setMessage] = useState('Preparando cámara y ubicación…');
  const [preview, setPreview] = useState<string | null>(null);
  const [result, setResult] = useState<{ time?: string; type?: string }>({});
  const [action, setAction] = useState<ClockAction>('in');
  const siteToken = new URLSearchParams(window.location.search).get('site') || undefined;
  const actionLabel = action === 'in' ? 'entrada' : 'salida';

  useEffect(() => {
    const sync = () => syncQueuedClocks().catch(() => undefined);
    sync();
    window.addEventListener('online', sync);
    startCamera();
    return () => {
      window.removeEventListener('online', sync);
      stopCamera();
    };
  }, []);

  const stopCamera = () => {
    streamRef.current?.getTracks().forEach(track => track.stop());
    streamRef.current = null;
    if (videoRef.current) videoRef.current.srcObject = null;
  };

  const startCamera = async () => {
    stopCamera();
    setPreview(null);
    setStatus('loading');
    setMessage('Preparando cámara y ubicación…');

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        position => setLocation({ lat: position.coords.latitude, lng: position.coords.longitude }),
        () => undefined,
        { enableHighAccuracy: true, timeout: 10000 },
      );
    }

    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: 'user' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      streamRef.current = stream;
      const video = videoRef.current;
      if (!video) throw new Error('No se encontró la vista de la cámara.');

      video.srcObject = stream;
      video.onloadedmetadata = async () => {
        try {
          await video.play();
          setStatus('ready');
          setMessage(navigator.onLine ? 'Elige entrada o salida, verifica tu rostro y toma la foto.' : 'Sin internet: la marcación quedará guardada en este celular.');
        } catch {
          setStatus('error');
          setMessage('No se pudo iniciar la cámara. Cierra otras aplicaciones que la estén usando e inténtalo de nuevo.');
        }
      };
    } catch (error: any) {
      setStatus('error');
      const denied = error?.name === 'NotAllowedError';
      setMessage(denied ? 'Debes permitir el acceso a la cámara para registrar asistencia.' : 'No se pudo abrir la cámara. Intenta nuevamente o usa otro navegador.');
    }
  };

  const capture = () => {
    if (!siteToken) {
      setStatus('error');
      setMessage('Escanea el QR fijo de la tienda para registrar tu asistencia.');
      return;
    }
    const video = videoRef.current;
    const canvas = canvasRef.current;
    if (!video || !canvas || !video.videoWidth || !video.videoHeight) {
      setMessage('La cámara todavía se está preparando. Espera hasta ver tu rostro e inténtalo de nuevo.');
      return;
    }

    canvas.width = Math.min(video.videoWidth, 960);
    canvas.height = Math.round(video.videoHeight * (canvas.width / video.videoWidth));
    const context = canvas.getContext('2d');
    if (!context) {
      setStatus('error');
      setMessage('No se pudo capturar la foto. Inténtalo nuevamente.');
      return;
    }
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    setPreview(canvas.toDataURL('image/jpeg', 0.72));
    stopCamera();
    setStatus('preview');
    setMessage(`Revisa tu foto y confirma la ${actionLabel}.`);
  };

  const sendClock = async () => {
    if (!preview || !siteToken) return;
    const payload: ClockPayload = {
      action,
      photo: preview,
      latitude: location?.lat,
      longitude: location?.lng,
      site_token: siteToken,
      offline: !navigator.onLine,
      captured_at: new Date().toISOString(),
    };
    setStatus('sending');
    setMessage(`Registrando ${actionLabel}…`);

    try {
      const response = await axios.post('/attendance/clock', payload);
      setResult({ time: response.data.time, type: response.data.type });
      setStatus('success');
      setMessage(response.data.message);
    } catch (error: any) {
      if (!navigator.onLine || !error.response) {
        await queueClock({ ...payload, offline: true });
        setStatus('queued');
        setMessage('Registro guardado sin conexión. Se sincronizará al volver internet.');
      } else {
        setStatus('error');
        setMessage(error.response.data?.message || 'No se pudo registrar la asistencia.');
      }
    }
  };

  const showCamera = status === 'loading' || status === 'ready';

  return <div className="min-h-screen bg-black flex items-center justify-center p-4 text-white">
    <div className="w-full max-w-md bg-gray-900 rounded-3xl overflow-hidden shadow-2xl">
      <div className="p-6 text-center border-b border-gray-800"><h1 className="text-2xl font-bold">Reloj checador</h1><p className="text-gray-400 text-sm mt-1">Entrada y salida con foto</p></div>
      <div className="p-6 text-center">
        {showCamera && <>
          <div className="mb-5 grid grid-cols-2 gap-3" aria-label="Tipo de marcación">
            <button type="button" onClick={() => setAction('in')} className={`flex items-center justify-center gap-2 rounded-xl border px-3 py-3 font-bold transition ${action === 'in' ? 'border-emerald-400 bg-emerald-500 text-white' : 'border-gray-700 bg-gray-800 text-gray-300'}`}><LogIn size={18} /> Entrada</button>
            <button type="button" onClick={() => setAction('out')} className={`flex items-center justify-center gap-2 rounded-xl border px-3 py-3 font-bold transition ${action === 'out' ? 'border-sky-400 bg-sky-500 text-white' : 'border-gray-700 bg-gray-800 text-gray-300'}`}><LogOut size={18} /> Salida</button>
          </div>
          <div className="relative aspect-[3/4] overflow-hidden rounded-2xl border-2 border-gray-700 bg-slate-950">
            <video ref={videoRef} autoPlay playsInline muted className="h-full w-full object-cover -scale-x-100" />
            {status === 'loading' && <div className="absolute inset-0 flex flex-col items-center justify-center bg-slate-950/80"><RefreshCw className="animate-spin text-blue-400" size={42} /><span className="mt-3 text-sm text-gray-300">Iniciando cámara…</span></div>}
          </div>
          <canvas ref={canvasRef} className="hidden" />
          <p className="mt-4 text-sm text-gray-300 flex justify-center gap-1"><MapPin size={16} /> {location ? 'GPS registrado' : 'GPS no disponible; se solicitará revisión'}</p>
          <p className="mt-2 text-sm text-gray-400">{message}</p>
          <button type="button" onClick={capture} disabled={status !== 'ready'} className="mt-6 inline-flex items-center gap-2 rounded-2xl bg-white px-8 py-4 font-bold text-black disabled:cursor-not-allowed disabled:opacity-50"><Camera size={20} /> Tomar foto para {actionLabel}</button>
        </>}
        {status === 'preview' && preview && <>
          <img src={preview} alt="Foto de asistencia" className="mx-auto aspect-[3/4] w-full rounded-2xl object-cover" />
          <p className="mt-4 text-sm text-gray-300">{message}</p>
          <div className="mt-6 flex gap-3"><button type="button" onClick={startCamera} className="flex flex-1 items-center justify-center gap-2 rounded-2xl bg-gray-800 px-4 py-4 font-bold"><RotateCcw size={18} /> Repetir</button><button type="button" onClick={sendClock} className="flex-1 rounded-2xl bg-white px-4 py-4 font-bold text-black">Confirmar {actionLabel}</button></div>
        </>}
        {status === 'sending' && <><RefreshCw className="mx-auto animate-spin text-blue-400" size={48} /><p className="mt-4">{message}</p></>}
        {(status === 'success' || status === 'queued') && <><CheckCircle className="mx-auto text-emerald-400" size={72} /><p className="mt-4 text-lg font-bold">{message}</p>{result.time && <p className="mt-2 text-gray-300">{result.type === 'in' ? 'Entrada' : 'Salida'}: {result.time}</p>}{status === 'queued' && <WifiOff className="mx-auto mt-3 text-amber-300" size={24} />}<a href="/staff/my-profile" className="mt-6 block rounded-xl bg-gray-800 py-3">Ir a mi perfil</a></>}
        {status === 'error' && <><AlertCircle className="mx-auto text-red-400" size={72} /><p className="mt-4">{message}</p><button type="button" onClick={startCamera} className="mt-6 inline-flex items-center gap-2 rounded-xl bg-gray-800 px-5 py-3"><RefreshCw size={18} /> Reintentar</button></>}
      </div>
    </div>
  </div>;
}