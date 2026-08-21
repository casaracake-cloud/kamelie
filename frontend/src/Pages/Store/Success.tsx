import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { CheckCircle2, MapPin, MessageCircle } from 'lucide-react';

export default function Success({ order_id, whatsapp_number }: { order_id?: string; whatsapp_number?: string | null }) {
  // En un entorno real generaríamos un link de WhatsApp pre-llenado
  const whatsappNumber = "59170012345"; // Número ficticio de Kamelie
  const whatsappMessage = `¡Hola Kamelie! Acabo de realizar el pago de mi orden web (ID: ${order_id || 'PENDIENTE'}). Te envío mi ubicación para coordinar la entrega por Yango.`;
  const configuredWhatsappNumber = (whatsapp_number || '').replace(/\D/g, '');
  const whatsappLink = `https://wa.me/${configuredWhatsappNumber}?text=${encodeURIComponent(whatsappMessage)}`;

  return (
    <div className="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-6 font-sans text-center">
      <Head title="¡Pago Exitoso! - Kamelie" />
      
      <motion.div 
        initial={{ scale: 0 }}
        animate={{ scale: 1 }}
        transition={{ type: "spring", bounce: 0.5 }}
        className="w-24 h-24 bg-green-100 text-green-500 rounded-full flex items-center justify-center mb-6 shadow-lg shadow-green-500/20"
      >
        <CheckCircle2 size={48} strokeWidth={2.5} />
      </motion.div>
      
      <h1 className="text-2xl font-black text-gray-900 mb-2">
        ¡Recibimos tu pedido!
      </h1>
      
      <p className="text-gray-500 leading-relaxed max-w-sm mb-8">
        Tu pago ha sido confirmado y la orden fue procesada con éxito. Ahora solo falta un pequeño paso.
      </p>

      <div className="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 w-full max-w-sm mb-8">
        <div className="bg-amber-50 w-12 h-12 rounded-xl flex items-center justify-center text-amber-500 mb-4 mx-auto">
          <MapPin size={24} />
        </div>
        <h3 className="font-bold text-gray-900 mb-2">Envíanos tu ubicación</h3>
        <p className="text-sm text-gray-600 mb-6">
          Haz clic en el botón de abajo para abrir WhatsApp y enviarnos tu PIN de ubicación exacta. Cotizaremos el envío de inmediato.
        </p>

        <a 
          href={whatsappLink}
          target="_blank"
          rel="noopener noreferrer"
          className="w-full bg-[#25D366] text-white font-bold py-4 rounded-2xl shadow-xl shadow-[#25D366]/30 flex items-center justify-center gap-2 active:scale-95 transition-transform"
        >
          <MessageCircle size={20} />
          Enviar mi ubicación
        </a>
      </div>

      <Link 
        href="/tienda"
        className="text-gray-500 font-semibold text-sm hover:text-gray-900 transition-colors"
      >
        Volver al inicio
      </Link>
    </div>
  );
}
