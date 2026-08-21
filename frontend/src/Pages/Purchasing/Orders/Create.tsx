import { Head, Link } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { ShoppingCart, Plus, Trash2, ArrowLeft, Save, Building2, PackageSearch } from 'lucide-react';
import axios from 'axios';

export default function CreatePurchaseOrder() {
  const [suppliers, setSuppliers] = useState<any[]>([]);
  const [products, setProducts] = useState<any[]>([]);
  
  const [form, setForm] = useState({
    supplier_id: '',
    expected_date: '',
    lines: [] as any[]
  });
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    Promise.all([
      axios.get('/api/v1/suppliers'),
      axios.get('/api/v1/products')
    ]).then(([suppRes, prodRes]) => {
      setSuppliers(suppRes.data.data || []);
      setProducts(prodRes.data.data || []);
    });
  }, []);

  const handleAddLine = () => {
    setForm({
      ...form,
      lines: [...form.lines, { product_id: '', quantity: '1', unit_price: '0' }]
    });
  };

  const handleRemoveLine = (index: number) => {
    const newLines = [...form.lines];
    newLines.splice(index, 1);
    setForm({ ...form, lines: newLines });
  };

  const handleLineChange = (index: number, field: string, value: string) => {
    const newLines = [...form.lines];
    newLines[index][field] = value;
    
    // Auto-fill price if product is selected
    if (field === 'product_id') {
      const selectedProduct = products.find(p => p.id === value);
      newLines[index].unit_price = selectedProduct ? parseFloat(selectedProduct.base_price || '0') : 0;
    }
    
    setForm({ ...form, lines: newLines });
  };

  const calculateTotal = () => {
    return form.lines.reduce((total, line) => {
      const qty = parseFloat(line.quantity) || 0;
      const price = parseFloat(line.unit_price) || 0;
      return total + (qty * price);
    }, 0);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    
    try {
      const companyId = products.length > 0 ? products[0].company_id : '00000000-0000-0000-0000-000000000001';
      
      const payload = {
        company_id: companyId,
        supplier_id: form.supplier_id,
        expected_date: form.expected_date,
        lines: form.lines.map(line => ({
          product_id: line.product_id,
          quantity: parseFloat(line.quantity),
          unit_price: parseFloat(line.unit_price)
        }))
      };

      await axios.post('/api/v1/purchasing/orders', payload);
      window.location.href = '/purchasing/orders';
    } catch (error) {
      console.error(error);
      alert("Error al guardar la orden de compra.");
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Nueva Orden de Compra" />
      
      <div className="max-w-4xl mx-auto">
        <div className="flex items-center gap-4 mb-8">
          <Link href="/purchasing/orders" className="p-2 hover:bg-gray-200 rounded-full transition-colors">
            <ArrowLeft size={24} className="text-gray-600" />
          </Link>
          <div className="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
            <ShoppingCart size={24} />
          </div>
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Crear Orden de Compra</h1>
            <p className="text-gray-500">Abastece tu inventario solicitando insumos a proveedores.</p>
          </div>
        </div>

        <form onSubmit={handleSubmit} className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          <div className="p-6 border-b border-gray-100 space-y-6">
            <div className="grid grid-cols-2 gap-6">
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                  <Building2 size={16} className="text-gray-400" />
                  Proveedor
                </label>
                <select 
                  required
                  value={form.supplier_id}
                  onChange={e => setForm({...form, supplier_id: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl py-2 px-4 focus:ring-2 focus:ring-blue-500 outline-none"
                >
                  <option value="">Seleccione un proveedor...</option>
                  {suppliers.map(s => (
                    <option key={s.id} value={s.id}>{s.name} (NIT: {s.tax_id})</option>
                  ))}
                </select>
              </div>
              
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-2">Fecha Esperada de Entrega</label>
                <input 
                  required
                  type="date" 
                  value={form.expected_date}
                  onChange={e => setForm({...form, expected_date: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-xl py-2 px-4 focus:ring-2 focus:ring-blue-500 outline-none"
                />
              </div>
            </div>
          </div>

          <div className="p-6 bg-gray-50">
            <div className="flex justify-between items-center mb-4">
              <h3 className="font-bold text-gray-900 flex items-center gap-2">
                <PackageSearch size={18} className="text-gray-500" />
                Ítems / Insumos
              </h3>
              <button 
                type="button"
                onClick={handleAddLine}
                className="text-sm px-3 py-1.5 bg-white border border-gray-200 text-blue-600 font-medium rounded-lg hover:bg-blue-50 flex items-center gap-1 shadow-sm"
              >
                <Plus size={16} /> Agregar Ítem
              </button>
            </div>

            {form.lines.length === 0 ? (
              <div className="text-center py-8 text-gray-400 border-2 border-dashed border-gray-200 rounded-xl bg-white">
                El carrito de compra está vacío.
              </div>
            ) : (
              <div className="space-y-3">
                {/* Encabezados para indicar el significado de cada casilla */}
                <div className="flex items-center gap-4 px-3 pb-2 border-b border-gray-200 text-xs font-bold text-gray-500 uppercase tracking-wider">
                  <div className="flex-1">Insumo / Producto</div>
                  <div className="w-32">Cantidad</div>
                  <div className="w-32">Precio Unit.</div>
                  <div className="w-32 text-right">Subtotal</div>
                  <div className="w-9"></div>
                </div>

                {form.lines.map((line, idx) => (
                  <div key={idx} className="flex items-center gap-4 bg-white p-3 rounded-xl border border-gray-200 shadow-sm">
                    <div className="flex-1">
                      <select 
                        required
                        value={line.product_id}
                        onChange={e => handleLineChange(idx, 'product_id', e.target.value)}
                        className="w-full bg-gray-50 border-none rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-100 outline-none text-sm"
                      >
                        <option value="">Seleccione insumo...</option>
                        {Object.entries(
                          products.reduce((acc, p) => {
                            const group = p.type || 'Otros';
                            if (!acc[group]) acc[group] = [];
                            acc[group].push(p);
                            return acc;
                          }, {} as Record<string, any[]>)
                        ).map(([groupName, items]: [string, any]) => (
                          <optgroup key={groupName} label={groupName.toUpperCase()}>
                            {items.map((p: any) => (
                              <option key={p.id} value={p.id}>{p.name}</option>
                            ))}
                          </optgroup>
                        ))}
                      </select>
                    </div>
                    <div className="w-32">
                      <input 
                        required
                        type="number" 
                        step="0.01"
                        min="0.01"
                        placeholder="Cant."
                        value={line.quantity}
                        onChange={e => handleLineChange(idx, 'quantity', e.target.value)}
                        className="w-full bg-gray-50 border-none rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-100 outline-none text-sm"
                      />
                    </div>
                    <div className="w-32">
                      <input 
                        required
                        type="number" 
                        step="0.01"
                        min="0"
                        placeholder="Precio Unit."
                        value={line.unit_price}
                        onChange={e => handleLineChange(idx, 'unit_price', e.target.value)}
                        className="w-full bg-gray-50 border-none rounded-lg py-2 px-3 focus:ring-2 focus:ring-blue-100 outline-none text-sm"
                      />
                    </div>
                    <div className="w-32 text-right text-sm font-medium text-gray-700">
                      Bs. {((parseFloat(line.quantity) || 0) * (parseFloat(line.unit_price) || 0)).toFixed(2)}
                    </div>
                    <button 
                      type="button"
                      onClick={() => handleRemoveLine(idx)}
                      className="p-2 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                    >
                      <Trash2 size={18} />
                    </button>
                  </div>
                ))}
              </div>
            )}

            <div className="mt-6 flex justify-end">
              <div className="bg-blue-100 text-blue-900 px-6 py-4 rounded-xl flex items-center gap-4">
                <div>
                  <p className="text-xs font-semibold text-blue-600 uppercase tracking-wider text-right">Total a Pagar</p>
                  <p className="text-2xl font-black">Bs. {calculateTotal().toFixed(2)}</p>
                </div>
              </div>
            </div>

          </div>

          <div className="p-6 border-t border-gray-100 flex justify-end gap-3">
            <Link href="/purchasing/orders" className="px-6 py-2.5 bg-gray-100 text-gray-700 font-medium rounded-xl hover:bg-gray-200 transition-colors">
              Cancelar
            </Link>
            <button 
              type="submit" 
              disabled={isSubmitting || form.lines.length === 0}
              className="px-6 py-2.5 bg-blue-600 text-white font-medium rounded-xl hover:bg-blue-700 transition-colors flex items-center gap-2 disabled:opacity-50 shadow-md shadow-blue-600/20"
            >
              <Save size={18} />
              {isSubmitting ? 'Guardando...' : 'Emitir Orden'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
