import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { ChevronLeft, User, CheckCircle2, CreditCard, Lock } from 'lucide-react';
import { useCart } from '../../Shared/CartContext';
import { usePage } from '@inertiajs/react';
import axios from 'axios';

export default function Checkout() {
  const { total, items, clearCart } = useCart();
  const { props } = usePage();
  const customerAuth = (props.auth as any)?.customer;
  const [isSubmitting, setIsSubmitting] = useState(false);

  if (!customerAuth) {
    return (
      <div className="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-6 font-sans text-center">
        <Head title="Checkout - Kamelie" />
        <div className="w-20 h-20 bg-indigo-100 text-indigo-500 rounded-full flex items-center justify-center mb-6">
          <Lock size={40} />
        </div>
        <h2 className="text-2xl font-black text-gray-900 mb-2">Inicia Sesión</h2>
        <p className="text-gray-500 mb-8 max-w-sm">
          Para acumular puntos en tus compras, necesitas iniciar sesión o registrarte.
        </p>
        <Link 
          href="/mi-cuenta/login"
          className="w-full max-w-xs bg-indigo-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-indigo-600/30 flex items-center justify-center gap-2 mb-4"
        >
          Iniciar Sesión
        </Link>
        <Link 
          href="/mi-cuenta/registro"
          className="text-indigo-600 font-semibold"
        >
          Crear una cuenta nueva
        </Link>
      </div>
    );
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    
    try {
      const response = await axios.post('/api/v1/store/checkout', {
        items: items.map(item => ({
          product_id: item.product_id,
          quantity: item.quantity
        }))
      });

      // Clear cart
      clearCart();
      
      // Redirect to Libelula payment url (or mock success page)
      window.location.href = response.data.payment_url;
      
    } catch (error) {
      console.error(error);
      alert('Hubo un error procesando el pedido. Intente nuevamente.');
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 font-sans pb-32">
      <Head title="Checkout - Kamelie" />

      {/* Header */}
      <header className="bg-white sticky top-0 z-40 shadow-sm border-b border-gray-100">
        <div className="px-4 py-4 flex items-center gap-4">
          <Link href="/tienda/carrito" className="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center text-gray-900 hover:bg-gray-100">
            <ChevronLeft size={24} />
          </Link>
          <h1 className="text-xl font-bold text-gray-900">Finalizar Compra</h1>
        </div>
      </header>

      <form onSubmit={handleSubmit} className="px-4 pt-6 space-y-6">
        
        {/* User Details */}
        <section className="bg-white p-5 rounded-3xl shadow-sm border border-gray-100 flex items-center justify-between">
          <div>
            <h2 className="font-bold text-gray-900 flex items-center gap-2">
              <User size={18} className="text-primary" />
              Comprando como
            </h2>
            <p className="text-sm text-gray-500 mt-1 ml-6">{customerAuth.customer?.name || customerAuth.email}</p>
          </div>
          <Link href="/mi-cuenta" className="text-xs text-indigo-600 font-semibold bg-indigo-50 px-3 py-1 rounded-full">
            Cambiar
          </Link>
        </section>

        {/* Payment Notice */}
        <div className="p-4 rounded-2xl bg-indigo-50 border border-indigo-100 flex gap-4 items-center">
          <CreditCard size={24} className="text-indigo-500 flex-shrink-0" />
          <p className="text-xs font-medium text-indigo-900 leading-relaxed">
            Serás redirigido a Libelula para realizar tu pago de forma segura por QR o Tarjeta. El costo de envío se coordinará aparte.
          </p>
        </div>

        {/* Resumen Fijo Abajo */}
        <div className="fixed bottom-0 left-0 right-0 bg-white shadow-[0_-8px_30px_rgba(0,0,0,0.08)] rounded-t-3xl border-t border-gray-100 px-6 py-6 pb-safe z-50">
          <div className="space-y-3 mb-6 text-sm text-gray-500">
            <div className="flex justify-between items-center text-gray-900">
              <span className="font-bold text-base">Total a Pagar</span>
              <span className="text-2xl font-black text-primary">Bs. {total.toFixed(2)}</span>
            </div>
            <p className="text-xs text-gray-400 text-center">* Envío no incluido. Se coordina al confirmar pago.</p>
          </div>
          <button 
            type="submit"
            disabled={isSubmitting || total === 0}
            className="w-full bg-indigo-600 text-white font-bold text-lg py-4 rounded-2xl shadow-xl shadow-indigo-600/30 flex items-center justify-center gap-2 active:scale-95 transition-transform disabled:opacity-70"
          >
            {isSubmitting ? (
              <span className="animate-pulse">Conectando con Libelula...</span>
            ) : (
              <>
                <CheckCircle2 size={20} />
                Pagar con Libelula
              </>
            )}
          </button>
        </div>
      </form>
    </div>
  );
}
