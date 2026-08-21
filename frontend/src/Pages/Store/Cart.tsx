import { Head, Link } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { ChevronLeft, Trash2, Minus, Plus, ShoppingBag } from 'lucide-react';
import { useCart } from '../../Shared/CartContext';

export default function Cart() {
  const { items, total, removeFromCart, updateQuantity } = useCart();

  if (items.length === 0) {
    return (
      <div className="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-6">
        <Head title="Carrito - Kamelie" />
        <div className="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center text-gray-400 mb-6">
          <ShoppingBag size={48} strokeWidth={1} />
        </div>
        <h2 className="text-xl font-bold text-gray-900 mb-2">Tu carrito está vacío</h2>
        <p className="text-gray-500 text-center mb-8 text-sm">Parece que aún no has agregado nada a tu carrito.</p>
        <Link 
          href="/tienda"
          className="bg-primary text-white font-bold py-4 px-8 rounded-2xl shadow-lg shadow-primary/20 active:scale-95 transition-transform"
        >
          Explorar Catálogo
        </Link>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50 font-sans pb-32">
      <Head title="Tu Carrito - Kamelie" />

      {/* Header */}
      <header className="bg-white sticky top-0 z-40 shadow-sm border-b border-gray-100">
        <div className="px-4 py-4 flex items-center gap-4">
          <Link href="/tienda" className="w-10 h-10 rounded-full bg-gray-50 flex items-center justify-center text-gray-900 hover:bg-gray-100">
            <ChevronLeft size={24} />
          </Link>
          <h1 className="text-xl font-bold text-gray-900">Tu Carrito</h1>
        </div>
      </header>

      {/* Lista de Items */}
      <main className="px-4 pt-6 space-y-4">
        {items.map((item) => (
          <motion.div 
            key={item.product_id}
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            exit={{ opacity: 0, x: -20 }}
            className="bg-white p-4 rounded-2xl flex gap-4 shadow-sm border border-gray-100"
          >
            <img 
              src={item.image_url} 
              alt={item.name} 
              className="w-20 h-20 rounded-xl object-cover bg-gray-100 flex-shrink-0"
            />
            <div className="flex-1 flex flex-col justify-between py-1">
              <div className="flex justify-between items-start gap-2">
                <h3 className="font-bold text-gray-900 text-sm leading-tight line-clamp-2">
                  {item.name}
                </h3>
                <button 
                  onClick={() => removeFromCart(item.product_id)}
                  className="text-red-400 p-1"
                >
                  <Trash2 size={16} />
                </button>
              </div>
              <div className="flex justify-between items-center mt-2">
                <span className="font-black text-primary">Bs. {item.price.toFixed(2)}</span>
                
                {/* Quantity Controls */}
                <div className="flex items-center gap-3 bg-gray-50 rounded-xl p-1">
                  <button 
                    onClick={() => updateQuantity(item.product_id, item.quantity - 1)}
                    className="w-7 h-7 rounded-lg bg-white shadow-sm flex items-center justify-center text-gray-600 font-bold"
                  >
                    <Minus size={14} />
                  </button>
                  <span className="text-sm font-bold w-4 text-center">{item.quantity}</span>
                  <button 
                    onClick={() => updateQuantity(item.product_id, item.quantity + 1)}
                    className="w-7 h-7 rounded-lg bg-white shadow-sm flex items-center justify-center text-gray-600 font-bold"
                  >
                    <Plus size={14} />
                  </button>
                </div>
              </div>
            </div>
          </motion.div>
        ))}
      </main>

      {/* Resumen Fijo Abajo */}
      <div className="fixed bottom-0 left-0 right-0 bg-white shadow-[0_-8px_30px_rgba(0,0,0,0.08)] rounded-t-3xl border-t border-gray-100 px-6 py-6 pb-safe z-50">
        <div className="flex justify-between items-center mb-6 text-gray-900">
          <span className="font-semibold">Subtotal</span>
          <span className="text-2xl font-black">Bs. {total.toFixed(2)}</span>
        </div>
        <Link 
          href="/tienda/checkout"
          className="w-full bg-gray-900 text-white font-bold text-lg py-4 rounded-2xl shadow-xl shadow-gray-900/20 flex items-center justify-center active:scale-95 transition-transform"
        >
          Proceder al Pago
        </Link>
      </div>
    </div>
  );
}
