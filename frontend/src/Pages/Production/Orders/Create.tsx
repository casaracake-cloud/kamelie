import { Head, Link } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Factory, ArrowLeft, Save, Cookie, Search, Tags } from 'lucide-react';
import axios from 'axios';

const PRODUCTION_CATEGORIES = [
  'Masas',
  'Toppings y rellenos',
  'Galletas',
  'Brownies',
  'Bizcochuelos',
  'Tortas',
  'Otros',
];

export default function CreateProductionOrder() {
  const [boms, setBoms] = useState<any[]>([]);
  const [inventory, setInventory] = useState<any[]>([]);
  const [requirements, setRequirements] = useState<any[]>([]);
  const [estimatedCost, setEstimatedCost] = useState(0);
  const [categoryFilter, setCategoryFilter] = useState('');
  const [productSearch, setProductSearch] = useState('');
  
  const [form, setForm] = useState({
    product_id: '',
    planned_quantity: '1',
    scheduled_date: new Date().toISOString().split('T')[0],
  });
  
  const [isSubmitting, setIsSubmitting] = useState(false);

  const availableBoms = boms
    .filter(bom => bom.status === 'Active')
    .filter(bom => !categoryFilter || (bom.product?.production_category || 'Otros') === categoryFilter)
    .filter(bom => !productSearch || (bom.product?.name || bom.reference).toLowerCase().includes(productSearch.toLowerCase()))
    .sort((a, b) => (a.product?.name || a.reference).localeCompare(b.product?.name || b.reference));

  useEffect(() => {
    // Cargar listas de materiales (recetas) y el inventario
    Promise.all([
      axios.get('/api/v1/production/boms', { params: { per_page: 100 } }),
      axios.get('/api/v1/inventory/levels')
    ]).then(([bomsRes, invRes]) => {
      setBoms(bomsRes.data.data || []);
      setInventory(invRes.data.data || []);
    }).catch(err => console.error(err));
  }, []);

  const selectedBom = boms.find(bom => bom.product_id === form.product_id && bom.status === 'Active') || boms.find(bom => bom.product_id === form.product_id);

  useEffect(() => {
    if (!selectedBom || Number(form.planned_quantity) <= 0) {
      setRequirements([]);
      setEstimatedCost(0);
      return;
    }
    axios.get(`/api/v1/production/boms/${selectedBom.id}/requirements`, { params: { quantity: form.planned_quantity } })
      .then(response => {
        setRequirements(response.data.components || []);
        setEstimatedCost(Number(response.data.estimated_total_cost) || 0);
      })
      .catch(() => setRequirements([]));
  }, [selectedBom?.id, form.planned_quantity]);

  // Encontrar el stock del producto seleccionado
  // Encontrar el stock del producto seleccionado
  const currentStock = inventory
    .filter(level => level.variant?.product_id === form.product_id)
    .reduce((total, level) => total + Number(level.quantity_on_hand || 0), 0);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    
    try {
      await axios.post('/api/v1/production/orders', {
        product_id: form.product_id,
        planned_quantity: parseFloat(form.planned_quantity),
        scheduled_date: form.scheduled_date
      });
      window.location.href = '/production/orders';
    } catch (error) {
      console.error(error);
      alert("Error al guardar la orden de producción.");
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Nueva Orden de Producción" />
      
      <div className="max-w-2xl mx-auto">
        <div className="flex items-center gap-4 mb-8">
          <Link href="/production/orders" className="p-2 hover:bg-gray-200 rounded-full transition-colors">
            <ArrowLeft size={24} className="text-gray-600" />
          </Link>
          <div className="w-10 h-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center">
            <Factory size={24} />
          </div>
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Crear Orden de Producción</h1>
            <p className="text-gray-500">Programa la fabricación (ej. horneado de galletas).</p>
          </div>
        </div>

        <form onSubmit={handleSubmit} className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          <div className="p-6 border-b border-gray-100 space-y-6">
            
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                <Cookie size={16} className="text-gray-400" />
                ¿Qué producto vamos a producir?
              </label>
              <div className="grid gap-3 mt-3 sm:grid-cols-2">
                <div>
                  <label className="block text-xs font-semibold text-gray-600 mb-1.5 flex items-center gap-1.5">
                    <Tags size={14} /> Categoría de producción
                  </label>
                  <select
                    value={categoryFilter}
                    onChange={e => {
                      setCategoryFilter(e.target.value);
                      setForm(current => ({ ...current, product_id: '' }));
                    }}
                    className="w-full bg-white border border-gray-200 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-orange-500 outline-none"
                  >
                    <option value="">Todas las categorías</option>
                    {PRODUCTION_CATEGORIES.map(category => <option key={category} value={category}>{category}</option>)}
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-gray-600 mb-1.5 flex items-center gap-1.5">
                    <Search size={14} /> Buscar receta
                  </label>
                  <input
                    value={productSearch}
                    onChange={e => setProductSearch(e.target.value)}
                    placeholder="Ej. compota, galleta..."
                    className="w-full bg-white border border-gray-200 rounded-lg py-2.5 px-3 text-sm focus:ring-2 focus:ring-orange-500 outline-none"
                  />
                </div>
              </div>

              <select 
                required
                value={form.product_id}
                onChange={e => setForm({...form, product_id: e.target.value})}
                className="w-full mt-3 bg-gray-50 border border-gray-200 rounded-xl py-3 px-4 focus:ring-2 focus:ring-orange-500 outline-none"
              >
                <option value="">Seleccione el producto a hornear / fabricar...</option>
                {availableBoms.map(bom => (
                  <option key={bom.id} value={bom.product_id}>
                    {bom.product?.name || bom.reference} (Receta v{bom.version})
                  </option>
                ))}
              </select>

              {categoryFilter && availableBoms.length === 0 && (
                <p className="mt-2 text-sm text-gray-500">No hay recetas activas en esta categoría.</p>
              )}
              
              {form.product_id && (
                <div className="mt-3 p-3 bg-blue-50 text-blue-800 rounded-lg text-sm flex items-center gap-2">
                  <span className="font-bold">Información de Inventario:</span>
                  Actualmente hay {currentStock} unidades de este producto en el almacén.
                </div>
              )}
            </div>

            <div className="grid grid-cols-2 gap-6">
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-2">Cantidad a fabricar</label>
                <input 
                  required
                  type="number" 
                  step="0.01"
                  min="0.01"
                  value={form.planned_quantity}
                  onChange={e => setForm({...form, planned_quantity: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl py-3 px-4 focus:ring-2 focus:ring-orange-500 outline-none"
                />
              </div>

              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-2">Fecha Programada</label>
                <input 
                  required
                  type="date" 
                  value={form.scheduled_date}
                  onChange={e => setForm({...form, scheduled_date: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl py-3 px-4 focus:ring-2 focus:ring-orange-500 outline-none"
                />
              </div>
            </div>

            {requirements.length > 0 && (
              <div className="rounded-xl border border-orange-100 bg-orange-50/50 p-4">
                <div className="flex justify-between items-center mb-3">
                  <h2 className="font-bold text-gray-900">Materiales que se descontarán</h2>
                  <span className="text-sm font-semibold text-orange-700">Costo estimado: Bs. {estimatedCost.toFixed(2)}</span>
                </div>
                <div className="space-y-2 text-sm">
                  {requirements.map(requirement => (
                    <div key={requirement.product_id} className="flex justify-between gap-3 border-t border-orange-100 pt-2 first:border-0 first:pt-0">
                      <span>{requirement.name}{requirement.usage ? <span className="text-gray-500"> · {requirement.usage}</span> : null}</span>
                      <span className={Number(requirement.available_quantity) < Number(requirement.quantity_required) ? 'font-bold text-red-600' : 'font-semibold text-gray-700'}>
                        {requirement.quantity_required} {requirement.unit} <span className="font-normal text-gray-500">(disponible: {requirement.available_quantity})</span>
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>

          <div className="p-6 bg-gray-50 flex justify-end gap-3">
            <Link href="/production/orders" className="px-6 py-2.5 bg-gray-200 text-gray-700 font-medium rounded-xl hover:bg-gray-300 transition-colors">
              Cancelar
            </Link>
            <button 
              type="submit" 
              disabled={isSubmitting || !form.product_id}
              className="px-6 py-2.5 bg-orange-600 text-white font-medium rounded-xl hover:bg-orange-700 transition-colors flex items-center gap-2 disabled:opacity-50 shadow-md shadow-orange-600/20"
            >
              <Save size={18} />
              {isSubmitting ? 'Guardando...' : 'Crear Orden'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
