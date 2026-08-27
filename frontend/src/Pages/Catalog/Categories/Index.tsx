import { Head } from '@inertiajs/react';
import { ListTree, Search, Plus, X, ArrowLeft } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';
import { Link } from '@inertiajs/react';

export default function CategoriesIndex() {
  const isStoreMode = new URLSearchParams(window.location.search).get('for_store') === '1';
  const [categories, setCategories] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);

  const [form, setForm] = useState({
    name: ''
  });
  const [isSubmitting, setIsSubmitting] = useState(false);

  const fetchCategories = () => {
    Promise.all([axios.get('/api/v1/categories'), axios.get('/api/v1/products')])
      .then(([categoryResponse, productResponse]) => {
        const allCategories = categoryResponse.data.data || [];
        const saleCategoryIds = new Set((productResponse.data.data || []).filter((product: any) => product.product_type === 'FinishedGood').map((product: any) => product.category_id));
        setCategories(isStoreMode ? allCategories.filter((category: any) => saleCategoryIds.has(category.id)) : allCategories);
      })
      .catch(err => {
        console.error("Error loading categories:", err);
        alert("Error cargando la lista de categorías. Revisa la consola.");
      })
      .finally(() => {
        setLoading(false);
      });
  };

  useEffect(() => {
    fetchCategories();
  }, []);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);

    try {
      if (editingId) {
        await axios.put(`/api/v1/categories/${editingId}`, { name: form.name });
      } else {
        const payload = {
          ...form,
          company_id: '00000000-0000-0000-0000-000000000001'
        };
        await axios.post('/api/v1/categories', payload);
      }
      setIsModalOpen(false);
      setEditingId(null);
      setForm({ name: '' });
      fetchCategories();
    } catch (error: any) {
      console.error(error);
      alert("Error: " + (error.response?.data?.message || error.message));
    } finally {
      setIsSubmitting(false);
    }
  };

  const openCreateModal = () => {
    setEditingId(null);
    setForm({ name: '' });
    setIsModalOpen(true);
  };

  const openEditModal = (category: { id?: string; name?: string }) => {
    if (!category?.id) {
      alert('No se pudo abrir la categoría. Actualiza la página e inténtalo nuevamente.');
      return;
    }

    setEditingId(String(category.id));
    setForm({ name: category.name ?? '' });
    setIsModalOpen(true);
  };

  const closeModal = () => {
    setIsModalOpen(false);
    setEditingId(null);
    setForm({ name: '' });
  };

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Categorías" />

      <div className="max-w-7xl mx-auto">
        <Link href="/catalog" className="inline-flex items-center gap-2 text-gray-500 hover:text-gray-700 mb-6 transition-colors">
          <ArrowLeft size={16} />
          Volver al Catálogo Global
        </Link>
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
              <ListTree size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Categorías</h1>
              <p className="text-gray-500">Jerarquía y agrupación de productos.</p>
            </div>
          </div>
          <button
            type="button"
            onClick={openCreateModal}
            className="px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-lg hover:bg-purple-700 transition-colors flex items-center gap-2"
          >
            <Plus size={16} />
            Nueva Categoría
          </button>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input
              type="text"
              placeholder="Buscar categoría..."
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-purple-100 outline-none text-sm"
            />
          </div>
        </div>

        {/* Data Table */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">
                <th className="px-6 py-4 font-medium">Nombre</th>
                <th className="px-6 py-4 font-medium text-right">Acciones</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              {loading ? (
                <tr>
                  <td colSpan={2} className="px-6 py-8 text-center text-gray-400">Cargando categorías...</td>
                </tr>
              ) : categories.length === 0 ? (
                <tr>
                  <td colSpan={2} className="px-6 py-8 text-center text-gray-400">No hay categorías registradas.</td>
                </tr>
              ) : (
                categories.map(item => (
                  <tr key={item.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-6 py-4">
                      <div className="font-bold text-gray-900">{item.name}</div>
                    </td>
                    <td className="px-6 py-4 text-right flex justify-end gap-3">
                      <button
                        type="button"
                        onClick={(event) => {
                          event.preventDefault();
                          openEditModal(item);
                        }}
                        className="text-purple-600 hover:text-purple-800 font-medium text-xs"
                      >
                        Editar
                      </button>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

      </div>

      {/* Modal Crear/Editar */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
          <div className="bg-white rounded-2xl w-full max-w-md overflow-hidden shadow-xl">
            <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
              <h3 className="text-lg font-bold text-gray-900">{editingId ? 'Editar Categoría' : 'Nueva Categoría'}</h3>
              <button type="button" onClick={closeModal} className="text-gray-400 hover:text-gray-600">
                <X size={20} />
              </button>
            </div>
            <form onSubmit={handleSubmit} className="p-6 space-y-4">
              <div>
                <label className="block text-sm font-semibold text-gray-700 mb-1">Nombre de la Categoría</label>
                <input
                  required
                  type="text"
                  value={form.name}
                  onChange={e => setForm({...form, name: e.target.value})}
                  className="w-full bg-gray-50 border border-gray-200 rounded-lg py-2 px-3 focus:ring-2 focus:ring-purple-500 outline-none"
                />
              </div>
              <div className="pt-4 flex justify-end gap-3">
                <button
                  type="button"
                  onClick={closeModal}
                  className="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-colors"
                >
                  Cancelar
                </button>
                <button
                  type="submit"
                  disabled={isSubmitting}
                  className="px-4 py-2 bg-purple-600 text-white font-medium rounded-lg hover:bg-purple-700 transition-colors disabled:opacity-50"
                >
                  {isSubmitting ? 'Guardando...' : 'Guardar Categoría'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
