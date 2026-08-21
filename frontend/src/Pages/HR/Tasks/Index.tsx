import { Head, Link } from '@inertiajs/react';
import { CheckSquare, Plus, X, ArrowLeft, Star } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function Tasks() {
    const [tasks, setTasks] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [formData, setFormData] = useState({
        title: '',
        reward_stars: 1,
    });

    useEffect(() => {
        fetchTasks();
    }, []);

    const fetchTasks = async () => {
        try {
            const response = await axios.get('/api/v1/hr/tasks');
            setTasks(response.data);
        } catch (error) {
            console.error('Error fetching tasks:', error);
        }
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await axios.post('/api/v1/hr/tasks', formData);
            setIsModalOpen(false);
            setFormData({ title: '', reward_stars: 1 });
            fetchTasks();
        } catch (error) {
            console.error('Error creating task:', error);
        }
    };

    return (
        <div className="min-h-screen bg-gray-50/50">
            <Head title="Checklists y Tareas" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Header */}
                <div className="flex justify-between items-center mb-8">
                    <div className="flex items-center gap-4">
                        <Link href="/dashboard" className="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                            <ArrowLeft className="w-6 h-6 text-gray-600" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                                <CheckSquare className="w-6 h-6 text-[#1A1A1A]" />
                                Checklists Diarios
                            </h1>
                            <p className="text-gray-500 mt-1">
                                Configura las tareas diarias que debe cumplir el personal (ej. Limpieza, Cuadre)
                            </p>
                        </div>
                    </div>
                    <button
                        onClick={() => setIsModalOpen(true)}
                        className="bg-[#1A1A1A] text-white px-4 py-2.5 rounded-lg flex items-center gap-2 hover:bg-black transition-colors shadow-sm"
                    >
                        <Plus className="w-5 h-5" />
                        <span>Nueva Tarea</span>
                    </button>
                </div>

                {/* List */}
                <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden max-w-3xl">
                    <div className="p-6 border-b border-gray-100 bg-gray-50/50">
                        <h3 className="font-semibold text-gray-700">Tareas Activas</h3>
                    </div>
                    <ul className="divide-y divide-gray-100">
                        {tasks.map((task: any) => (
                            <li key={task.id} className="p-6 hover:bg-gray-50 transition-colors flex justify-between items-center">
                                <div className="flex items-start gap-4">
                                    <div className="mt-1 w-5 h-5 border-2 border-gray-300 rounded-md"></div>
                                    <div>
                                        <p className="font-semibold text-gray-900">{task.title}</p>
                                        <p className="text-sm text-gray-500 mt-1">Se requiere confirmación diaria al cerrar caja</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2 bg-amber-50 px-3 py-1.5 rounded-lg border border-amber-100">
                                    <Star className="w-4 h-4 fill-amber-500 text-amber-500" />
                                    <span className="font-bold text-amber-600">+{task.reward_stars}</span>
                                </div>
                            </li>
                        ))}
                        {tasks.length === 0 && (
                            <li className="p-8 text-center text-gray-500">
                                No hay tareas configuradas todavía.
                            </li>
                        )}
                    </ul>
                </div>
            </div>

            {/* Modal */}
            {isModalOpen && (
                <div className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden">
                        <div className="flex items-center justify-between p-6 border-b border-gray-100">
                            <h2 className="text-xl font-bold text-gray-900">Nueva Tarea Diaria</h2>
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
                                    Título de la tarea *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={formData.title}
                                    onChange={(e) => setFormData({ ...formData, title: e.target.value })}
                                    className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                                    placeholder="Ej. Limpiar vitrina de postres"
                                />
                            </div>

                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1">
                                    Recompensa en Estrellas *
                                </label>
                                <div className="flex items-center gap-3">
                                    <input
                                        type="number"
                                        required
                                        min="1"
                                        max="50"
                                        value={formData.reward_stars}
                                        onChange={(e) => setFormData({ ...formData, reward_stars: parseInt(e.target.value) || 1 })}
                                        className="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                                    />
                                    <Star className="w-6 h-6 fill-amber-500 text-amber-500" />
                                </div>
                                <p className="text-xs text-gray-500 mt-2">Cuántas estrellas ganará el vendedor por completar esto.</p>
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
                                    Guardar Tarea
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </div>
    );
}
