import { Head, Link, router } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { ChevronLeft, ShoppingBag, Minus, Plus, Heart } from 'lucide-react';
import { useCart } from '../../Shared/CartContext';

export default function ProductDetail({ id }: { id: string }) {
  const [product, setProduct] = useState<any>(null);
  const [quantity, setQuantity] = useState(1);
  const { addToCart } = useCart();

  useEffect(() => {
    // Simular carga de producto
    setTimeout(() => {
      setProduct({
        id: id,
        name: 'Torta Red Velvet Especial',
        price: 150.00,
        description: 'Nuestra icónica torta Red Velvet, elaborada con el bizcocho más suave e hidratado, intercalado con generosas capas de nuestro frosting original de queso crema. Perfecta para cumpleaños o aniversarios. Rinde 15 porciones.',
        image_url: 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80',
        type: 'physical' // Trigger para Yango si fuera 'torta'
      });
    }, 400);
  }, [id]);

  const handleAdd = () => {
    if (!product) return;
    addToCart({
      product_id: product.id,
      name: product.name,
      price: product.price,
      quantity,
      image_url: product.image_url,
      type: product.type
    });
    // Navegar atrás o al carrito
    router.visit('/tienda');
  };

  if (!product) {
    return <div className="min-h-screen bg-gray-50 animate-pulse" />;
  }

  return (
    <div className="min-h-screen bg-white font-sans pb-28">
      <Head title={`${product.name} - Kamelie`} />

      {/* Imagen Header */}
      <div className="relative h-96 bg-gray-100">
        <img 
          src={product.image_url} 
          alt={product.name}
          className="w-full h-full object-cover"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent" />
        
        {/* Nav */}
        <div className="absolute top-0 left-0 right-0 p-4 flex justify-between items-center z-10 pt-safe">
          <Link href="/tienda" className="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white hover:bg-white/30 transition-colors">
            <ChevronLeft size={24} />
          </Link>
          <button className="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white hover:bg-white/30 transition-colors">
            <Heart size={20} />
          </button>
        </div>
      </div>

      {/* Contenido */}
      <div className="px-5 py-6 bg-white relative -mt-6 rounded-t-3xl shadow-[0_-8px_30px_rgba(0,0,0,0.05)]">
        <div className="flex justify-between items-start gap-4 mb-4">
          <h1 className="text-2xl font-extrabold text-gray-900 leading-tight">
            {product.name}
          </h1>
          <span className="text-2xl font-black text-primary whitespace-nowrap">
            Bs. {product.price.toFixed(2)}
          </span>
        </div>

        <p className="text-gray-500 leading-relaxed text-sm mb-8">
          {product.description}
        </p>

        {/* Cantidad Selector */}
        <div className="flex items-center gap-4 bg-gray-50 p-4 rounded-2xl mb-8">
          <span className="font-semibold text-gray-700 flex-1">Cantidad</span>
          <div className="flex items-center gap-4">
            <button 
              onClick={() => setQuantity(Math.max(1, quantity - 1))}
              className="w-10 h-10 rounded-xl bg-white shadow-sm flex items-center justify-center text-gray-900 font-bold active:scale-95"
            >
              <Minus size={18} />
            </button>
            <span className="text-xl font-bold w-6 text-center">{quantity}</span>
            <button 
              onClick={() => setQuantity(quantity + 1)}
              className="w-10 h-10 rounded-xl bg-white shadow-sm flex items-center justify-center text-gray-900 font-bold active:scale-95"
            >
              <Plus size={18} />
            </button>
          </div>
        </div>
      </div>

      {/* Fixed Bottom Action */}
      <div className="fixed bottom-0 left-0 right-0 p-4 bg-white/90 backdrop-blur-xl border-t border-gray-100 pb-safe z-50">
        <button 
          onClick={handleAdd}
          className="w-full bg-primary text-white font-bold text-lg py-4 rounded-2xl shadow-lg shadow-primary/30 flex items-center justify-center gap-2 active:scale-95 transition-transform"
        >
          <ShoppingBag size={20} />
          Agregar por Bs. {(product.price * quantity).toFixed(2)}
        </button>
      </div>
    </div>
  );
}
