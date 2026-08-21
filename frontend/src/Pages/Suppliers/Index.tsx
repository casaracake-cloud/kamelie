import { Layout } from '@/Shared/Layout';
import { Head } from '@inertiajs/react';
import { Truck, Search, Filter, Plus, X } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function SuppliersIndex() {
  const [suppliers, setSuppliers] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [isModalOpen, setIsModalOpen] = useState(false);
  
  const [form, setForm] = useState({
    name: '',
    tax_id: ''
  });
  const [isSubmitting, setIsSubmitting] = useState(false);

  const fetchSuppliers = () => {
    axios.get('/api/v1/suppliers')
      .then(res => {
        setSuppliers(res.data.data || []);
      })
      .catch(err => {
        console.error("Error loading suppliers:", err);
        alert("Error cargando la lista de proveedores. Revisa la consola.");
      })
      .finally(() => {
        setLoading(false);
      });
  };

  useEffect(() => {
    fetchSuppliers();
  }, []);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    
    try {
      const payload = {
        ...form,
        company_id: '00000000-0000-0000-0000-000000000001'
      };

      await axios.post('/api/v1/suppliers', payload);
      setIsModalOpen(false);
      setForm({ name: '', tax_id: '' });
      fetchSuppliers();
    } catch (error: any) {
      console.error(error);
      alert("Error: " + (error.response?.data?.message || error.message));
    } finally {
      setIsSubmitting(false);
    }
  };

  const breadcrumbs = [
    { label: 'Personas', url: '/personas' },
    { label: 'Directorio de Proveedores' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Directorio de Proveedores" />
      
      <div className="p-8 pb-8 flex-1 overflow-auto">
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center">
              <Truck size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Directorio de Proveedores</h1>
              <p className="text-gray-500">Gestión centralizada de socios de abastecimiento.</p>
            </div>
          </div>
          <button 
            onClick={() => setIsModalOpen(true)}
            className="px-4 py-2 bg-teal-600 text-white text-sm font-medium rounded-lg hover:bg-teal-700 transition-colors flex items-center gap-2"
          >
            <Plus size={16} />
            Nuevo Proveedor
          </button>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por código, nombre o Tax ID..." 
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-teal-100 outline-none text-sm"
            />
          </div>
          <button className="px-4 py-2 bg-gray-50 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100 transition-colors flex items-center gap-2 border border-gray-200">
            <Filter size={16} />
            Filtros
          </button>
        </div>

        {/* Data Table */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">
                <th className="px-6 py-4 font-medium">Código</th>
                <th className="px-6 py-4 font-medium">Proveedor</th>
                <th className="px-6 py-4 font-medium">Celular</th>
                <th className="px-6 py-4 font-medium">Estado</th>
                <th className="px-6 py-4 font-medium text-right">Acciones</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              {loading ? (
                <tr>
                  <td colSpan={5} className="px-6 py-8 text-center text-gray-400">Cargando proveedores...</td>
                </tr>
              ) : suppliers.length === 0 ? (
                <tr>
                  <td colSpan={5} className="px-6 py-8 text-center text-gray-400">No hay proveedores registrados.</td>
                </tr>
              ) : (
                suppliers.map(sup => (
                  <tr key={sup.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-6 py-4 font-mono text-gray-500">{sup.code || 'SUP-XXX'}</td>
                    <td className="px-6 py-4">
                      <div className="font-bold text-gray-900">{sup.name}</div>
                    </td>
                    <td className="px-6 py-4 text-gray-500">{sup.tax_id}</td>
                    <td className="px-6 py-4">
                      <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                        {sup.status || 'Active'}
                      </span>
                    </td>
                    <td className="px-6 py-4 text-right flex justify-end gap-3">
                      {sup.tax_id && (
                        <a 
                          href={`https://wa.me/${sup.tax_id.replace(/\D/g,'')}`}
                          target="_blank"
                          rel="noreferrer"
                          className="text-green-600 hover:text-green-800 font-medium text-xs flex items-center gap-1"
                        >
                          WhatsApp
                        </a>
                      )}
                      <button className="text-teal-600 hover:text-teal-800 font-medium text-xs">Ver Detalle</button>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

      </div>

      {/* Modal Crear Proveedor */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
          <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-xl">
            <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
              <h3 className="text-lg font-bold text-gray-900">Nuevo Proveedor</h3>
              <button onClick={() => setIsModalOpen(false)} className="text-gray-400 hover:text-gray-600">
                <X size={20} />
              </button>
            </div>
            <form onSubmit={handleSubmit} className="p-6 space-y-4">
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-1">Nombre o Razón Social</label>
                <input 
                  required
                  type="text" 
                  value={form.name}
                  onChange={e => setForm({...form, name: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-lg py-2 px-3 focus:ring-2 focus:ring-teal-500 outline-none"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-1">Celular / Teléfono</label>
                <input 
                  required
                  type="text" 
                  value={form.tax_id}
                  onChange={e => setForm({...form, tax_id: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-lg py-2 px-3 focus:ring-2 focus:ring-teal-500 outline-none"
                />
              </div>
              <div className="pt-4 flex justify-end gap-3">
                <button 
                  type="button" 
                  onClick={() => setIsModalOpen(false)}
                  className="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-colors"
                >
                  Cancelar
                </button>
                <button 
                  type="submit" 
                  disabled={isSubmitting}
                  className="px-4 py-2 bg-teal-600 text-white font-medium rounded-lg hover:bg-teal-700 transition-colors disabled:opacity-50"
                >
                  {isSubmitting ? 'Guardando...' : 'Guardar Proveedor'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
      </div>
    </Layout>
  );
}
