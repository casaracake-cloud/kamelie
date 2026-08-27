import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowDownAZ, ArrowLeft, ArrowUpAZ, Filter, PackageSearch, Plus, Search, X } from 'lucide-react';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import axios from 'axios';

const normalizeName = (value: string) => value
  .trim()
  .replace(/\s+/g, ' ')
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '')
  .toLocaleLowerCase();

const productUsageLabel = (type: string) => ({
  RawMaterial: 'Insumo / materia prima',
  SemiFinished: 'Producto interno',
  FinishedGood: 'Producto de venta',
}[type] || 'Producto de venta');

export default function ProductsIndex() {
  const isStoreMode = new URLSearchParams(window.location.search).get('for_store') === '1';
  const [products, setProducts] = useState<any[]>([]);
  const [allProducts, setAllProducts] = useState<any[]>([]);
  const [categories, setCategories] = useState<any[]>([]);
  const [brands, setBrands] = useState<any[]>([]);
  const [units, setUnits] = useState<any[]>([]);
  const [search, setSearch] = useState('');
  const [categoryFilter, setCategoryFilter] = useState('all');
  const [usageFilter, setUsageFilter] = useState('all');
  const [sortBy, setSortBy] = useState('name-asc');
  const [loading, setLoading] = useState(true);
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isEditMode, setIsEditMode] = useState(false);
  const [form, setForm] = useState({
    id: '', name: '', category_id: '', brand_id: '', base_unit_id: '', type: 'physical', product_type: 'FinishedGood', base_price: '0', image_url: '',
  });

  const fetchData = async () => {
    try {
      setLoading(true);
      const [prodRes, catRes, brandRes, unitRes] = await Promise.all([
        axios.get('/api/v1/products'), axios.get('/api/v1/categories'), axios.get('/api/v1/brands'), axios.get('/api/v1/units'),
      ]);
      const all = prodRes.data.data || [];
      setAllProducts(all);
      setProducts(isStoreMode ? all.filter((product: any) => product.product_type === 'FinishedGood') : all);
      setCategories(catRes.data.data || []);
      setBrands(brandRes.data.data || []);
      setUnits(unitRes.data.data || []);
    } catch (error) {
      console.error('Error loading catalog:', error);
      alert('No se pudieron cargar los productos. Intenta actualizar la página.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { void fetchData(); }, []);

  const filteredProducts = useMemo(() => {
    const query = normalizeName(search);
    const categoryName = (product: any) => categories.find((category) => category.id === product.category_id)?.name || 'Sin categoría';

    return products
      .filter((product) => !query || normalizeName(product.name || '').includes(query))
      .filter((product) => categoryFilter === 'all' || String(product.category_id) === categoryFilter)
      .filter((product) => usageFilter === 'all' || product.product_type === usageFilter)
      .sort((first, second) => {
        if (sortBy === 'name-desc') return (second.name || '').localeCompare(first.name || '', 'es');
        if (sortBy === 'category-asc') {
          const categoryComparison = categoryName(first).localeCompare(categoryName(second), 'es');
          return categoryComparison || (first.name || '').localeCompare(second.name || '', 'es');
        }
        return (first.name || '').localeCompare(second.name || '', 'es');
      });
  }, [products, search, categoryFilter, usageFilter, sortBy, categories]);

  const duplicateProduct = useMemo(() => {
    const normalized = normalizeName(form.name);
    if (!normalized) return null;
    return allProducts.find((product) => product.id !== form.id && normalizeName(product.name || '') === normalized) || null;
  }, [allProducts, form.id, form.name]);

  const openNew = () => {
    setForm({ id: '', name: '', category_id: '', brand_id: '', base_unit_id: '', type: 'physical', product_type: 'FinishedGood', base_price: '0', image_url: '' });
    setIsEditMode(false);
    setIsModalOpen(true);
  };

  const openEdit = (product: any) => {
    setForm({ id: product.id, name: product.name || '', category_id: product.category_id || '', brand_id: product.brand_id || '', base_unit_id: product.base_unit_id || '', type: product.type || 'physical', product_type: product.product_type || 'FinishedGood', base_price: String(product.base_price ?? '0'), image_url: product.image_url || '' });
    setIsEditMode(true);
    setIsModalOpen(true);
  };

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    if (duplicateProduct) {
      alert(`Ya existe "${duplicateProduct.name}". Usa esa ficha para ingresar stock o edítala.`);
      return;
    }
    setIsSubmitting(true);
    try {
      const formData = new FormData();
      Object.entries(form).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
          formData.append(key, value as string | Blob);
        }
      });

      if (isEditMode) {
        formData.append('_method', 'PUT');
        await axios.post(`/api/v1/products/${form.id}`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });
      } else {
        await axios.post('/api/v1/products', formData, {
          headers: { 'Content-Type': 'multipart/form-data' }
        });
      }
      setIsModalOpen(false);
      await fetchData();
    } catch (error: any) {
      console.error('Error saving product:', error);
      const errors = error.response?.data?.errors;
      const firstError = errors ? Object.values(errors).flat()[0] : null;
      alert(`Error: ${firstError || error.response?.data?.message || 'No se pudo guardar el producto.'}`);
    } finally {
      setIsSubmitting(false);
    }
  };

  const breadcrumbs = [{ label: 'Productos', url: '/productos' }, { label: 'Catalogo de productos', url: '/catalog' }, { label: 'Productos y variantes' }];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Productos" />
      <main className="flex-1 overflow-auto p-5 sm:p-8">
        <div className="mx-auto max-w-7xl">
          <Link href="/catalog" className="mb-6 inline-flex items-center gap-2 text-sm text-gray-500 transition-colors hover:text-gray-800"><ArrowLeft size={16} /> Volver al catalogo</Link>
          <div className="mb-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div className="flex items-start gap-3"><div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700"><PackageSearch size={24} /></div><div><h1 className="text-2xl font-bold text-gray-900">Productos y variantes</h1><p className="mt-1 max-w-2xl text-sm text-gray-500">Crea cada producto una sola vez. Para tortas, brownies o tres leches ya preparados, crea la ficha como producto de venta y luego registra sus unidades en Productos y stock.</p></div></div>
            <button onClick={openNew} className="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700"><Plus size={17} /> Nuevo producto</button>
          </div>
          <div className="mb-6 rounded-2xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-950"><strong>Orden recomendado:</strong> crea la ficha de la torta o brownie aqui, usa <strong>Producto listo</strong> en el stock para cargar lo que ya tienes, y mas adelante vincula una receta a esta misma ficha. No se duplicara el producto.</div>
          <section className="mb-6 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
              <div className="relative flex-1"><Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} /><input value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Buscar por nombre..." className="w-full rounded-lg bg-gray-50 py-2.5 pl-10 pr-4 text-sm outline-none ring-blue-100 focus:ring-2" /></div>
              <label className="flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700"><Filter size={17} className="text-gray-400" /><span className="sr-only">Filtrar por categoría</span><select value={categoryFilter} onChange={(event) => setCategoryFilter(event.target.value)} className="min-w-40 bg-transparent outline-none"><option value="all">Todas las categorías</option>{categories.slice().sort((first, second) => (first.name || '').localeCompare(second.name || '', 'es')).map((category) => <option key={category.id} value={String(category.id)}>{category.name}</option>)}</select></label>
              <select aria-label="Filtrar por uso" value={usageFilter} onChange={(event) => setUsageFilter(event.target.value)} className="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700 outline-none"><option value="all">Todos los usos</option><option value="RawMaterial">Insumos</option><option value="SemiFinished">Productos internos</option><option value="FinishedGood">Productos de venta</option></select>
              <select aria-label="Ordenar productos" value={sortBy} onChange={(event) => setSortBy(event.target.value)} className="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-700 outline-none"><option value="name-asc">Nombre: A a Z</option><option value="name-desc">Nombre: Z a A</option><option value="category-asc">Categoría: A a Z</option></select>
            </div>
            <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-sm"><span className="inline-flex items-center gap-1.5 text-gray-500">{sortBy === 'name-desc' ? <ArrowDownAZ size={16} /> : <ArrowUpAZ size={16} />} {filteredProducts.length} producto{filteredProducts.length === 1 ? '' : 's'} visible{filteredProducts.length === 1 ? '' : 's'}</span>{(categoryFilter !== 'all' || usageFilter !== 'all' || search) && <button type="button" onClick={() => { setSearch(''); setCategoryFilter('all'); setUsageFilter('all'); }} className="inline-flex items-center gap-1.5 font-semibold text-blue-600 hover:text-blue-800"><X size={16} /> Limpiar filtros</button>}</div>
          </section>
          <div className="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm"><div className="overflow-x-auto"><table className="w-full min-w-[700px] text-left text-sm"><thead><tr className="border-b border-gray-100 bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><th className="px-6 py-4">Producto</th><th className="px-6 py-4">Categoria</th><th className="px-6 py-4">Uso</th><th className="px-6 py-4">Unidad</th><th className="px-6 py-4 text-right">Acciones</th></tr></thead><tbody className="divide-y divide-gray-100">
            {loading && <tr><td colSpan={5} className="px-6 py-10 text-center text-gray-400">Cargando productos...</td></tr>}
            {!loading && filteredProducts.length === 0 && <tr><td colSpan={5} className="px-6 py-10 text-center text-gray-400">No hay productos que coincidan.</td></tr>}
            {!loading && filteredProducts.map((product) => <tr key={product.id} className="transition-colors hover:bg-gray-50"><td className="px-6 py-4 font-semibold text-gray-900">{product.name}</td><td className="px-6 py-4 text-gray-600">{categories.find((category) => category.id === product.category_id)?.name || 'Sin categoria'}</td><td className="px-6 py-4"><span className="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{productUsageLabel(product.product_type)}</span></td><td className="px-6 py-4 text-gray-600">{product.base_unit?.abbreviation || product.baseUnit?.abbreviation || '-'}</td><td className="px-6 py-4 text-right"><button onClick={() => openEdit(product)} className="text-xs font-semibold text-blue-600 hover:text-blue-800">Editar</button></td></tr>)}
          </tbody></table></div></div>
        </div>
      </main>
      {isModalOpen && <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-900/50 p-4 backdrop-blur-sm"><div className="my-8 w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-xl"><div className="flex items-center justify-between border-b border-gray-100 px-6 py-4"><h2 className="text-lg font-bold text-gray-900">{isEditMode ? 'Editar producto' : 'Nuevo producto'}</h2><button onClick={() => setIsModalOpen(false)} className="rounded-lg p-1 text-gray-400 hover:bg-gray-100"><X size={20} /></button></div><form onSubmit={handleSubmit} className="space-y-4 p-6">
        <div className="grid gap-4 sm:grid-cols-2"><label className="block text-sm font-semibold text-gray-700">Nombre del producto<input required value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} placeholder="Ej. Brownie clasico" className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2" /></label><label className="block text-sm font-semibold text-gray-700">Precio de venta (Bs.)<input required type="number" min="0" step="0.01" value={form.base_price} onChange={(event) => setForm({ ...form, base_price: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2" /></label></div>
        {duplicateProduct && <div className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950"><strong>Ya existe "{duplicateProduct.name}".</strong> No lo crees otra vez: usa esa ficha para ingresar stock o edita su informacion.</div>}
        <div className="grid gap-4 sm:grid-cols-2"><label className="block text-sm font-semibold text-gray-700">Categoria<select required value={form.category_id} onChange={(event) => setForm({ ...form, category_id: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2"><option value="">Selecciona...</option>{categories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}</select></label><label className="block text-sm font-semibold text-gray-700">Marca (opcional)<select value={form.brand_id} onChange={(event) => setForm({ ...form, brand_id: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2"><option value="">Sin marca</option>{brands.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}</select></label></div>
        <div className="grid gap-4 sm:grid-cols-2"><label className="block text-sm font-semibold text-gray-700">Unidad base<select required value={form.base_unit_id} onChange={(event) => setForm({ ...form, base_unit_id: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2"><option value="">Selecciona...</option>{units.map((unit) => <option key={unit.id} value={unit.id}>{unit.name} ({unit.abbreviation})</option>)}</select></label><label className="block text-sm font-semibold text-gray-700">Formato<select required value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2"><option value="physical">Producto fisico</option><option value="service">Servicio</option></select></label></div>
        <label className="block text-sm font-semibold text-gray-700">Uso del producto<select value={form.product_type} onChange={(event) => setForm({ ...form, product_type: event.target.value })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2"><option value="RawMaterial">Insumo / materia prima (harina, huevos, leche)</option><option value="SemiFinished">Producto interno (masa, topping, relleno)</option><option value="FinishedGood">Producto de venta (galleta, torta, brownie)</option></select></label>        <label className="block text-sm font-semibold text-gray-700">Foto del producto (opcional)<input type="file" accept="image/*" onChange={(event) => setForm({ ...form, image_url: event.target.files?.[0] || '' })} className="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 font-normal outline-none ring-blue-100 focus:ring-2" /><span className="mt-1 block text-xs font-normal text-gray-500">Sube una imagen desde tu computadora. Si la dejas vacía se verá un marcador con iniciales.</span></label>
        <div className="flex justify-end gap-3 border-t border-gray-100 pt-5"><button type="button" onClick={() => setIsModalOpen(false)} className="rounded-lg bg-gray-100 px-4 py-2.5 font-semibold text-gray-700 hover:bg-gray-200">Cancelar</button><button type="submit" disabled={isSubmitting || Boolean(duplicateProduct)} className="rounded-lg bg-blue-600 px-4 py-2.5 font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">{isSubmitting ? 'Guardando...' : 'Guardar producto'}</button></div>
      </form></div></div>}
    </Layout>
  );
}