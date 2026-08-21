import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Filter, Plus, Search, ShoppingBag, Star } from 'lucide-react';
import axios from 'axios';
import { useCart } from '../../Shared/CartContext';

const fallbackImage = 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?auto=format&fit=crop&w=800&q=80';

export default function Catalog() {
  const [products, setProducts] = useState<any[]>([]);
  const [categories, setCategories] = useState<any[]>([]);
  const [settings, setSettings] = useState<any>(null);
  const [search, setSearch] = useState('');
  const [categoryId, setCategoryId] = useState('');
  const [loading, setLoading] = useState(true);
  const { itemCount, total, addToCart } = useCart();

  useEffect(() => {
    const timer = window.setTimeout(async () => {
      setLoading(true);
      try {
        const response = await axios.get('/api/v1/store/catalog', { params: { search, category_id: categoryId || undefined } });
        setProducts(response.data.products || []);
        setCategories(response.data.categories || []);
        setSettings(response.data.settings || null);
      } catch { setProducts([]); } finally { setLoading(false); }
    }, 250);
    return () => window.clearTimeout(timer);
  }, [search, categoryId]);

  const addProduct = (product: any) => addToCart({
    product_id: product.id,
    name: product.name,
    price: Number(product.base_price),
    quantity: 1,
    image_url: product.image_url || fallbackImage,
    type: product.category?.name?.toLowerCase().includes('torta') ? 'cake' : 'standard',
  });

  return <div className="min-h-screen bg-gray-50 pb-24 font-sans">
    <Head title="Tienda Kamelie" />
    <header className="sticky top-0 z-40 bg-white shadow-sm">
      <div className="flex items-center justify-between px-4 py-3"><Link href="/tienda" className="flex items-center gap-2"><span className="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-white"><Star size={16} /></span><h1 className="text-xl font-bold text-gray-900">Kamelie</h1></Link><Link href="/mi-cuenta" className="text-sm font-bold text-primary">Mi cuenta</Link></div>
      <div className="px-4 pb-4"><div className="relative"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={20} /><input value={search} onChange={e => setSearch(e.target.value)} placeholder="¿Qué se te antoja hoy?" className="w-full rounded-2xl border-0 bg-gray-100 py-3 pl-10 pr-4 focus:ring-2 focus:ring-primary/20" /></div></div>
    </header>
    {settings && <section className="mx-4 mt-4 overflow-hidden rounded-3xl bg-gray-900 text-white">{settings.hero_image_url && <img src={settings.hero_image_url} alt="Campaña Kamelie" className="h-36 w-full object-cover opacity-60" />}<div className={settings.hero_image_url ? 'relative -mt-16 p-5' : 'p-5'}><h2 className="text-2xl font-black">{settings.hero_title}</h2><p className="mt-2 text-sm text-white/80">{settings.hero_subtitle}</p></div></section>}
    <div className="flex gap-3 overflow-x-auto px-4 py-4"><button onClick={() => setCategoryId('')} className={`whitespace-nowrap rounded-full px-5 py-2 text-sm font-semibold ${!categoryId ? 'bg-gray-900 text-white' : 'border border-gray-200 bg-white text-gray-600'}`}>Todas</button>{categories.map(category => <button key={category.id} onClick={() => setCategoryId(category.id)} className={`whitespace-nowrap rounded-full px-5 py-2 text-sm font-semibold ${categoryId === category.id ? 'bg-gray-900 text-white' : 'border border-gray-200 bg-white text-gray-600'}`}>{category.name}</button>)}</div>
    <main className="px-4">{loading ? <div className="grid grid-cols-2 gap-4">{[1, 2, 3, 4].map(id => <div key={id} className="h-56 animate-pulse rounded-2xl bg-white" />)}</div> : products.length === 0 ? <div className="rounded-3xl bg-white p-10 text-center text-gray-500"><Filter className="mx-auto mb-3 text-gray-300" /><p className="font-bold">No hay productos disponibles</p><p className="mt-1 text-sm">Prueba otra categoría o vuelve pronto.</p></div> : <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">{products.map(product => <article key={product.id} className="flex overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm"><div className="flex flex-1 flex-col"><Link href={`/tienda/producto/${product.id}`} className="aspect-square"><img src={product.image_url || fallbackImage} alt={product.name} className="h-full w-full object-cover" /></Link><div className="flex flex-1 flex-col p-3"><Link href={`/tienda/producto/${product.id}`} className="line-clamp-2 text-sm font-bold text-gray-900">{product.name}</Link><div className="mt-auto flex items-end justify-between pt-2"><span className="font-bold text-primary">Bs. {Number(product.base_price).toFixed(2)}</span><button onClick={() => addProduct(product)} aria-label={`Agregar ${product.name}`} className="flex h-8 w-8 items-center justify-center rounded-full bg-primary/10 text-primary"><Plus size={18} /></button></div></div></div></article>)}</div>}</main>
    {itemCount > 0 && <div className="fixed bottom-4 left-4 right-4 z-50"><Link href="/tienda/carrito" className="flex items-center justify-between rounded-2xl bg-gray-900 p-4 text-white shadow-xl"><span className="flex items-center gap-3"><ShoppingBag size={20} />{itemCount} producto(s)</span><strong>Bs. {total.toFixed(2)} · Ver carrito</strong></Link></div>}
  </div>;
}
