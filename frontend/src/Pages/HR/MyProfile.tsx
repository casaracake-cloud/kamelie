// React unused in React 17+ with Vite
import { Layout } from '../../Shared/Layout';
import { motion } from 'framer-motion';
import { usePage, useForm } from '@inertiajs/react';
import { useState } from 'react';
import axios from 'axios';
import { Star, CheckCircle2, Circle, Clock, DollarSign, Calendar, Target, Award, LogIn, LogOut, Sparkles } from 'lucide-react';

interface Task {
  id: string;
  title: string;
  reward_stars: number;
  is_completed: boolean;
}

interface Payment {
  id: string;
  amount: string;
  payment_date: string;
  concept: string;
}

interface StaffUser {
  id: string;
  first_name: string;
  last_name: string;
  email: string;
  job_title: string;
  stars_accumulated: number;
  photo_url?: string | null;
}

interface AttendanceRecord {
  id: string;
  date: string;
  clock_in_time?: string | null;
  clock_out_time?: string | null;
  worked_minutes: number;
  late_minutes: number;
  stars_earned: number;
  status: 'open' | 'manual' | 'on_time' | 'late';
  message: string;
}

interface AttendanceSummary {
  month_attended_days: number;
  month_worked_minutes: number;
  month_late_minutes: number;
  month_stars: number;
}

interface StarHistory {
  date: string;
  stars: number;
  label: string;
  type: 'task' | 'attendance';
}

const formatTime = (value?: string | null) => value ? value.slice(0, 5) : '--:--';
const formatHours = (minutes: number) => `${Math.floor(minutes / 60)} h ${minutes % 60} min`;

export default function MyProfile() {
  const { staffUser, today, tasks, payments, attendance = [], attendanceSummary, starHistory = [] } = usePage().props as unknown as { 
    staffUser: StaffUser, 
    today: string,
    tasks: Task[], 
    payments: Payment[],
    attendance: AttendanceRecord[],
    attendanceSummary: AttendanceSummary,
    starHistory: StarHistory[],
  };

  const { post, processing } = useForm();
  const [photoUrl, setPhotoUrl] = useState(staffUser.photo_url || '');

  const uploadPhoto = (file?: File) => {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = async () => {
      const photo = String(reader.result);
      await axios.put('/api/v1/hr/my-profile', { photo_url: photo });
      setPhotoUrl(photo);
    };
    reader.readAsDataURL(file);
  };

  const handleCompleteTask = (taskId: string) => {
    post(`/staff/tasks/${taskId}/complete`, {
      preserveScroll: true
    });
  };

  const progress = tasks.length > 0 ? (tasks.filter(t => t.is_completed).length / tasks.length) * 100 : 0;
  const todayAttendance = attendance.find(record => record.date === today);

  return (
    <Layout>
      <div className="p-6 md:p-8 max-w-7xl mx-auto space-y-6">
        
        {/* Encabezado del Perfil */}
        <div className="bg-white/80 backdrop-blur-xl rounded-3xl shadow-sm border border-gray-100 p-8 flex flex-col md:flex-row items-center gap-8 relative overflow-hidden">
          <div className="absolute top-0 right-0 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl -mr-20 -mt-20"></div>
          
          <label className="w-32 h-32 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white text-4xl font-bold shadow-xl border-4 border-white z-10 relative overflow-hidden cursor-pointer">
            {photoUrl ? <img src={photoUrl} alt="Foto de perfil" className="w-full h-full object-cover" /> : <>{staffUser.first_name.charAt(0)}{staffUser.last_name.charAt(0)}</>}
            <input type="file" accept="image/*" capture="user" className="hidden" onChange={event => uploadPhoto(event.target.files?.[0])} />
            <div className="absolute -bottom-2 -right-2 bg-yellow-400 text-yellow-900 text-xs font-bold px-2 py-1 rounded-full shadow border-2 border-white flex items-center gap-1">
              <Star size={12} fill="currentColor" /> {staffUser.stars_accumulated}
            </div>
          </label>
          
          <div className="text-center md:text-left z-10">
            <h1 className="text-4xl font-bold text-gray-900 mb-2">{staffUser.first_name} {staffUser.last_name}</h1>
            <p className="text-xl text-indigo-600 font-medium mb-4">{staffUser.job_title}</p>
            <div className="flex flex-wrap justify-center md:justify-start gap-4">
               <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium bg-gray-100 text-gray-700">
                {staffUser.email}
              </span>
              <span className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">
                <Award size={16} />
                Nivel Oro
              </span>
            </div>
          </div>
        </div>

        {/* Mi jornada y resumen del mes */}
        <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
          <div className="lg:col-span-2 rounded-3xl border border-indigo-100 bg-gradient-to-br from-indigo-600 to-violet-600 p-6 text-white shadow-lg">
            <div className="flex items-start justify-between gap-4">
              <div>
                <p className="text-sm font-semibold text-indigo-100">Mi jornada de hoy</p>
                <h2 className="mt-1 text-2xl font-bold">{todayAttendance ? (todayAttendance.status === 'open' ? 'Turno en curso' : 'Jornada registrada') : 'Aún no marcaste asistencia'}</h2>
              </div>
              <Clock size={30} className="text-indigo-100" />
            </div>
            <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
              <div className="rounded-2xl bg-white/15 p-3"><div className="flex items-center gap-1 text-xs text-indigo-100"><LogIn size={14} /> Entrada</div><p className="mt-1 text-xl font-bold">{formatTime(todayAttendance?.clock_in_time)}</p></div>
              <div className="rounded-2xl bg-white/15 p-3"><div className="flex items-center gap-1 text-xs text-indigo-100"><LogOut size={14} /> Salida</div><p className="mt-1 text-xl font-bold">{formatTime(todayAttendance?.clock_out_time)}</p></div>
              <div className="col-span-2 rounded-2xl bg-white/15 p-3 sm:col-span-1"><div className="text-xs text-indigo-100">Horas de hoy</div><p className="mt-1 text-xl font-bold">{formatHours(todayAttendance?.worked_minutes || 0)}</p></div>
            </div>
            <p className="mt-4 rounded-xl bg-white/15 px-4 py-3 text-sm font-medium">{todayAttendance?.message || 'Escanea el QR al llegar para registrar tu entrada.'}</p>
          </div>
          <div className="rounded-3xl border border-amber-100 bg-amber-50 p-6 shadow-sm">
            <div className="flex items-center gap-2 text-amber-700"><Sparkles size={22} /><h2 className="font-bold">Este mes</h2></div>
            <div className="mt-4 space-y-3 text-sm"><div className="flex justify-between"><span className="text-gray-600">Días asistidos</span><strong>{attendanceSummary?.month_attended_days || 0}</strong></div><div className="flex justify-between"><span className="text-gray-600">Horas trabajadas</span><strong>{formatHours(attendanceSummary?.month_worked_minutes || 0)}</strong></div><div className="flex justify-between"><span className="text-gray-600">Atrasos</span><strong className={(attendanceSummary?.month_late_minutes || 0) > 0 ? 'text-amber-700' : 'text-emerald-600'}>{attendanceSummary?.month_late_minutes || 0} min</strong></div><div className="flex justify-between border-t border-amber-200 pt-3"><span className="text-gray-600">Estrellas por horario</span><strong className="text-amber-700">+{attendanceSummary?.month_stars || 0} ★</strong></div></div>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Columna Izquierda: Checklist y Progreso */}
          <div className="lg:col-span-2 space-y-6">
            
            {/* Checklist Diario */}
            <div className="bg-white/80 backdrop-blur-xl rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
              <div className="px-6 py-5 border-b border-gray-100 flex items-center justify-between">
                <div>
                  <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <Target size={24} className="text-indigo-500" />
                    Mi Checklist de Hoy
                  </h2>
                  <p className="text-sm text-gray-500 mt-1">Completa tus tareas para ganar estrellas</p>
                </div>
                <div className="text-right">
                  <span className="text-2xl font-bold text-indigo-600">{Math.round(progress)}%</span>
                </div>
              </div>
              
              {/* Barra de progreso */}
              <div className="h-1.5 w-full bg-gray-100">
                <motion.div 
                  className="h-full bg-indigo-500" 
                  initial={{ width: 0 }}
                  animate={{ width: `${progress}%` }}
                  transition={{ duration: 0.5 }}
                />
              </div>

              <div className="p-4">
                {tasks.length > 0 ? (
                  <div className="space-y-2">
                    {tasks.map(task => (
                      <motion.div 
                        key={task.id}
                        whileHover={{ scale: 1.01 }}
                        className={`p-4 rounded-2xl flex items-center justify-between transition-colors ${
                          task.is_completed ? 'bg-emerald-50/50 border border-emerald-100' : 'bg-gray-50 hover:bg-gray-100 border border-gray-100'
                        }`}
                      >
                        <div className="flex items-center gap-3">
                          <button 
                            onClick={() => !task.is_completed && handleCompleteTask(task.id)}
                            disabled={task.is_completed || processing}
                            className={`transition-colors ${task.is_completed ? 'text-emerald-500' : 'text-gray-300 hover:text-indigo-500'}`}
                          >
                            {task.is_completed ? <CheckCircle2 size={28} /> : <Circle size={28} />}
                          </button>
                          <span className={`font-medium ${task.is_completed ? 'text-emerald-900 line-through opacity-70' : 'text-gray-900'}`}>
                            {task.title}
                          </span>
                        </div>
                        <div className="flex items-center gap-1 text-yellow-600 bg-yellow-50 px-2.5 py-1 rounded-full text-sm font-bold">
                          <Star size={14} fill="currentColor" /> +{task.reward_stars}
                        </div>
                      </motion.div>
                    ))}
                  </div>
                ) : (
                  <div className="text-center py-10">
                    <CheckCircle2 size={48} className="mx-auto text-emerald-400 mb-3" />
                    <h3 className="text-lg font-medium text-gray-900">¡Día libre de tareas!</h3>
                    <p className="text-gray-500 text-sm">No tienes checklist asignado para hoy.</p>
                  </div>
                )}
              </div>
            </div>
          </div>

          {/* Columna Derecha: Pagos y Stats */}
          <div className="space-y-6">
            {/* Historial de estrellas */}
            <div className="bg-white/80 backdrop-blur-xl rounded-3xl shadow-sm border border-gray-100 p-6">
              <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2 mb-4"><Star size={22} className="text-amber-500" fill="currentColor" /> Mis últimas estrellas</h2>
              {starHistory.length ? <div className="space-y-3">{starHistory.slice(0, 6).map((entry, index) => <div key={`${entry.type}-${entry.date}-${index}`} className="flex items-center justify-between rounded-xl bg-amber-50/70 p-3"><div><p className="text-sm font-semibold text-gray-900">{entry.label}</p><p className="mt-0.5 text-xs text-gray-500">{entry.date}</p></div><span className="rounded-full bg-amber-100 px-2.5 py-1 text-sm font-bold text-amber-700">+{entry.stars} ★</span></div>)}</div> : <p className="rounded-xl bg-gray-50 p-4 text-sm text-gray-500">Completa tu checklist y llega puntual para comenzar a acumular estrellas.</p>}
            </div>
            
            {/* Historial de Pagos */}
            <div className="bg-white/80 backdrop-blur-xl rounded-3xl shadow-sm border border-gray-100 p-6">
              <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2 mb-6">
                <DollarSign size={24} className="text-emerald-500" />
                Historial de Pagos
              </h2>

              {payments.length > 0 ? (
                <div className="space-y-4">
                  {payments.map(payment => (
                    <div key={payment.id} className="flex items-center justify-between p-3 rounded-2xl bg-gray-50 border border-gray-100 hover:border-gray-200 transition-colors">
                      <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600">
                          <DollarSign size={18} />
                        </div>
                        <div>
                          <p className="font-semibold text-gray-900">{payment.concept}</p>
                          <div className="flex items-center gap-1 text-xs text-gray-500 mt-0.5">
                            <Calendar size={12} /> {new Date(payment.payment_date).toLocaleDateString()}
                          </div>
                        </div>
                      </div>
                      <div className="font-bold text-emerald-700">
                        Bs {Number(payment.amount).toFixed(2)}
                      </div>
                    </div>
                  ))}
                </div>
              ) : (
                <div className="text-center py-8 bg-gray-50 rounded-2xl border border-gray-100 border-dashed">
                  <Clock size={32} className="mx-auto text-gray-300 mb-2" />
                  <p className="text-gray-500 text-sm">Aún no hay registros de pago</p>
                </div>
              )}
            </div>

          </div>
        </div>

        {/* Historial personal de asistencia */}
        <div className="overflow-hidden rounded-3xl border border-gray-100 bg-white/80 shadow-sm backdrop-blur-xl">
          <div className="border-b border-gray-100 px-6 py-5"><h2 className="flex items-center gap-2 text-xl font-bold text-gray-900"><Calendar size={22} className="text-indigo-500" /> Mi historial de asistencia</h2><p className="mt-1 text-sm text-gray-500">Tus últimas 31 marcaciones. Las horas se calculan al registrar salida.</p></div>
          <div className="overflow-x-auto"><table className="min-w-[760px] w-full text-left text-sm"><thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><tr><th className="px-6 py-3">Fecha</th><th className="px-4 py-3">Entrada</th><th className="px-4 py-3">Salida</th><th className="px-4 py-3">Horas</th><th className="px-4 py-3">Resultado</th><th className="px-4 py-3">Mensaje</th></tr></thead><tbody className="divide-y divide-gray-100">{attendance.length ? attendance.map(record => <tr key={record.id}><td className="px-6 py-4 font-semibold text-gray-900">{record.date}</td><td className="px-4 py-4 text-emerald-700 font-semibold">{formatTime(record.clock_in_time)}</td><td className="px-4 py-4 text-gray-700 font-semibold">{formatTime(record.clock_out_time)}</td><td className="px-4 py-4">{formatHours(record.worked_minutes)}</td><td className="px-4 py-4"><span className={`rounded-full px-2.5 py-1 text-xs font-bold ${record.status === 'late' ? 'bg-amber-50 text-amber-700' : record.status === 'open' ? 'bg-indigo-50 text-indigo-700' : record.status === 'manual' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700'}`}>{record.status === 'late' ? `Atraso ${record.late_minutes} min` : record.status === 'open' ? 'Salida pendiente' : record.status === 'manual' ? 'Ajuste manual' : `Puntual +${record.stars_earned} ★`}</span></td><td className="px-4 py-4 text-gray-600">{record.message}</td></tr>) : <tr><td colSpan={6} className="px-6 py-10 text-center text-gray-500">Aún no tienes registros de asistencia.</td></tr>}</tbody></table></div>
        </div>
      </div>
    </Layout>
  );
}
