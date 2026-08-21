import { Head, Link } from '@inertiajs/react';
import { Wheat, Search, Plus, X, ArrowLeft } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function RawMaterials() {
    const [materials, setMaterials] = useState([]);
    const [categories, setCategories] = useState([]);
    const [brands, setBrands] = useState([]);
    const [units, setUnits] = useState([]);
    const [warehouses, setWarehouses] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [formData, setFormData] = useState({
        name: '',
        category_id: '',
        brand_id: '',
        base_unit_id: '',
        initial_quantity: '',
        unit_cost: '',
        warehouse_id: '',
    });

    useEffect(() => {
        fetchMaterials();
        fetchDependencies();
    }, []);

    const fetchMaterials = async () => {
        try {
            const response = await axios.get('/api/v1/production/raw-materials');
            setMaterials(response.data);
        } catch (error) {
            console.error('Error fetching raw materials:', error);
        }
    };

    const fetchDependencies = async () => {
        try {
            const [catRes, brandRes, unitRes, warehouseRes] = await Promise.all([
                axios.get('/api/v1/categories'),
                axios.get('/api/v1/brands'),
                axios.get('/api/v1/units'),
                axios.get('/api/v1/production/warehouses')
            ]);
            setCategories(catRes.data);
            setBrands(brandRes.data);
            setUnits(unitRes.data);
            setWarehouses(warehouseRes.data);
        } catch (error) {
            console.error('Error fetching dependencies:', error);
        }
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await axios.post('/api/v1/production/raw-materials', formData);
            setIsModalOpen(false);
            setFormData({ name: '', category_id: '', brand_id: '', base_unit_id: '', initial_quantity: '', unit_cost: '', warehouse_id: '' });
            fetchMaterials();
        } catch (error) {
            console.error('Error creating material:', error);
        }
    };

    const filteredMaterials = materials.filter((material: any) =>
        material.name.toLowerCase().includes(searchQuery.toLowerCase())
    );

    return (
        <div className="min-h-screen bg-gray-50/50">
            <Head title="Materia Prima" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Header */}
                <div className="flex justify-between items-center mb-8">
                    <div className="flex items-center gap-4">
                        <Link href="/catalog" className="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                            <ArrowLeft className="w-6 h-6 text-gray-600" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                                <Wheat className="w-6 h-6 text-[#1A1A1A]" />
                                Materia Prima e Insumos
                            </h1>
                            <p className="text-gray-500 mt-1">
                                Gestiona los ingredientes que usarás en tus recetas
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={() => setIsModalOpen(true)}
                        className="bg-[#1A1A1A] text-white px-4 py-2.5 rounded-lg flex items-center gap-2 hover:bg-black transition-colors shadow-sm"
                    >
                        <Plus className="w-5 h-5" />
                        <span>Nuevo Insumo</span>
                    </button>
                </div>

                {/* Filters */}
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
                    <div className="flex-1 relative">
                        <Search className="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            type="text"
                            placeholder="Buscar insumo por nombre..."
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                        />
                    </div>
                </div>

                {/* Table */}
                <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left">
                            <thead>
                                <tr className="bg-gray-50/50 border-b border-gray-100">
                                    <th className="font-semibold text-gray-600 px-6 py-4">Insumo</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Categoría</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Marca</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Unidad Base</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {filteredMaterials.map((material: any) => (
                                    <tr key={material.id} className="hover:bg-gray-50/50 transition-colors">
                                        <td className="px-6 py-4">
                                            <span className="font-medium text-gray-900">{material.name}</span>
                                        </td>
                                        <td className="px-6 py-4 text-gray-600">
                                            {material.category?.name || '-'}
                                        </td>
                                        <td className="px-6 py-4 text-gray-600">
                                            {material.brand?.name || '-'}
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                {material.base_unit?.abbreviation || '-'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <button className="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                                Editar
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {/* Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden">
                        <div className="flex items-center justify-between p-6 border-b border-gray-100">
                            <h2 className="text-xl font-bold text-gray-900">Nuevo Insumo</h2>
                            <button
                                onClick={() => setIsModalOpen(false)}
                                className="text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-full"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handleSubmit} className="p-6 space-y-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Nombre del Insumo *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={formData.name}
                                    onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                                    className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5 focus:border-gray-300"
                                    placeholder="Ej. Harina de Trigo 000"
                                />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Categoría *
                                </label>
                                <select
                                    required
                                    value={formData.category_id}
                                    onChange={(e) => setFormData({ ...formData, category_id: e.target.value })}
                                    className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5 focus:border-gray-300"
                                >
                                    <option value="">Selecciona una categoría...</option>
                                    {categories.map((cat: any) => (
                                        <option key={cat.id} value={cat.id}>{cat.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Marca *
                                </label>
                                <select
                                    required
                                    value={formData.brand_id}
                                    onChange={(e) => setFormData({ ...formData, brand_id: e.target.value })}
                                    className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5 focus:border-gray-300"
                                >
                                    <option value="">Selecciona una marca...</option>
                                    {brands.map((brand: any) => (
                                        <option key={brand.id} value={brand.id}>{brand.name}</option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Unidad de Medida *
                                </label>
                                <select
                                    required
                                    value={formData.base_unit_id}
                                    onChange={(e) => setFormData({ ...formData, base_unit_id: e.target.value })}
                                    className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5 focus:border-gray-300"
                                >
                                    <option value="">Selecciona una unidad... (ej. Kg)</option>
                                    {units.map((unit: any) => (
                                        <option key={unit.id} value={unit.id}>{unit.name} ({unit.abbreviation})</option>
                                    ))}
                                </select>
                            </div>

                            <div className="border-t border-gray-100 pt-4 space-y-4">
                                <p className="text-sm font-semibold text-gray-800">Stock y costo inicial <span className="font-normal text-gray-500">(opcional)</span></p>
                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Cantidad</label>
                                        <input type="number" min="0.01" step="0.01" value={formData.initial_quantity} onChange={(e) => setFormData({ ...formData, initial_quantity: e.target.value })} className="w-full px-4 py-2 border border-gray-200 rounded-lg" placeholder="Ej. 50" />
                                    </div>
                                    <div>
                                        <label className="block text-sm font-medium text-gray-700 mb-1">Costo por unidad (Bs.)</label>
                                        <input type="number" min="0" step="0.01" value={formData.unit_cost} onChange={(e) => setFormData({ ...formData, unit_cost: e.target.value })} className="w-full px-4 py-2 border border-gray-200 rounded-lg" placeholder="Ej. 8.50" />
                                    </div>
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1">Almacén</label>
                                    <select value={formData.warehouse_id} onChange={(e) => setFormData({ ...formData, warehouse_id: e.target.value })} className="w-full px-4 py-2 border border-gray-200 rounded-lg">
                                        <option value="">Selecciona el almacén...</option>
                                        {warehouses.map((warehouse: any) => <option key={warehouse.id} value={warehouse.id}>{warehouse.name}</option>)}
                                    </select>
                                </div>
                            </div>

                            <div className="pt-4 flex justify-end gap-3 border-t border-gray-50">
                                <button
                                    type="button"
                                    onClick={() => setIsModalOpen(false)}
                                    className="px-4 py-2 text-gray-600 hover:text-gray-900 font-medium transition-colors"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    className="bg-[#1A1A1A] text-white px-6 py-2 rounded-lg font-medium hover:bg-black transition-colors shadow-sm"
                                >
                                    Guardar Insumo
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}
