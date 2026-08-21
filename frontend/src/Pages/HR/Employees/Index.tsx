import { Head, Link } from '@inertiajs/react';
import { Users, Search, Star, QrCode, ArrowLeft, Plus, X } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function Employees() {
    const [employees, setEmployees] = useState([]);
    const [searchQuery, setSearchQuery] = useState('');
    const [selectedQr, setSelectedQr] = useState<string | null>(null);
    const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
    const [formData, setFormData] = useState({ first_name: '', last_name: '', email: '', password: '', role_id: '' });
    const [roles, setRoles] = useState<any[]>([]);
    const [errorMsg, setErrorMsg] = useState('');

    useEffect(() => {
        fetchEmployees();
        axios.get('/api/v1/roles').then(response => setRoles(response.data.data || response.data || [])).catch(() => undefined);
    }, []);

    const fetchEmployees = async () => {
        try {
            const response = await axios.get('/api/v1/hr/employees');
            setEmployees(response.data);
        } catch (error) {
            console.error('Error fetching employees:', error);
        }
    };

    const handleGenerateQr = async (userId: string) => {
        try {
            const response = await axios.post(`/api/v1/hr/employees/${userId}/qr`);
            const slug = response.data.qr_slug;
            const fullUrl = `${window.location.origin}/rate/${slug}`;
            setSelectedQr(fullUrl);
            fetchEmployees(); // refresh to show stars/qr if it was just generated
        } catch (error) {
            console.error('Error generating QR:', error);
        }
    };

    const handleCreateEmployee = async (e: React.FormEvent) => {
        e.preventDefault();
        setErrorMsg('');
        try {
            await axios.post('/api/v1/hr/employees', formData);
            setIsCreateModalOpen(false);
            setFormData({ first_name: '', last_name: '', email: '', password: '', role_id: '' });
            fetchEmployees();
        } catch (error: any) {
            console.error('Error creating employee:', error);
            if (error.response?.data?.message) {
                setErrorMsg(error.response.data.message);
            } else {
                setErrorMsg('Ocurrió un error al guardar el empleado.');
            }
        }
    };

    const handleCreateAttendanceSite = async () => {
        const name = window.prompt('Nombre del punto de asistencia (ej. Tienda principal)');
        if (!name?.trim()) return;

        try {
            const response = await axios.post('/api/v1/hr/attendance-sites', { name: name.trim() });
            const url = response.data.attendance_url;
            setSelectedQr(url);
            await navigator.clipboard?.writeText(url);
            window.alert('Punto creado. El enlace fue copiado para convertirlo en QR e imprimirlo en la tienda.');
        } catch (error: any) {
            setErrorMsg(error.response?.data?.message || 'No se pudo crear el punto de asistencia.');
        }
    };

    const filteredEmployees = employees.filter((emp: any) =>
        `${emp.first_name} ${emp.last_name}`.toLowerCase().includes(searchQuery.toLowerCase())
    );

    return (
        <div className="min-h-screen bg-gray-50/50">
            <Head title="Personal" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Header */}
                <div className="flex justify-between items-center mb-8">
                    <div className="flex items-center gap-4">
                        <Link href="/dashboard" className="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                            <ArrowLeft className="w-6 h-6 text-gray-600" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-black text-gray-900">Personal y Vendedoras</h1>
                            <p className="text-gray-500 mt-1">Gestiona tu equipo y sus perfiles de calificación</p>
                        </div>
                    </div>
                    <div className="flex gap-4">
                        <a 
                            href={`/feedback?company_id=${(employees[0] as any)?.company_id || ''}`}
                            target="_blank"
                            className="px-4 py-2 bg-purple-100 text-purple-700 font-bold rounded-lg hover:bg-purple-200 transition-colors flex items-center gap-2"
                        >
                            <QrCode className="w-5 h-5" />
                            Portal de Calificación (Tienda)
                        </a>
                        <button
                            onClick={handleCreateAttendanceSite}
                            className="px-4 py-2 bg-blue-100 text-blue-700 font-bold rounded-lg hover:bg-blue-200 transition-colors flex items-center gap-2"
                        >
                            <QrCode className="w-5 h-5" />
                            Crear QR de asistencia
                        </button>
                        <button 
                            onClick={() => setIsCreateModalOpen(true)}
                            className="px-4 py-2 bg-gray-900 text-white font-bold rounded-lg hover:bg-gray-800 transition-colors flex items-center gap-2"
                        >
                            <Plus className="w-5 h-5" />
                            Agregar Personal
                        </button>
                    </div>
                </div>

                <div className="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 mb-6">
                    <div className="relative">
                        <Search className="w-5 h-5 text-gray-400 absolute left-3 top-1/2 transform -translate-y-1/2" />
                        <input 
                            type="text" 
                            placeholder="Buscar personal..." 
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-xl focus:ring-2 focus:ring-purple-500 transition-shadow"
                        />
                    </div>
                </div>

                {filteredEmployees.length === 0 ? (
                    <div className="text-center py-12">
                        <p className="text-gray-500">No hay personal registrado. Agrega tu primera vendedora.</p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        {filteredEmployees.map((employee: any) => (
                            <div key={employee.id} className="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-md transition-shadow relative overflow-hidden">
                                <div className="absolute top-0 right-0 bg-yellow-50 px-3 py-2 rounded-bl-2xl">
                                    <div className="flex items-center gap-1">
                                        <Star className="w-4 h-4 text-yellow-500 fill-current" />
                                        <span className="font-bold text-yellow-700">{Number(employee.stars_accumulated || 0).toFixed(1)}</span>
                                    </div>
                                </div>
                                
                                <div className="flex items-center gap-4 mb-4">
                                    <div className="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center font-bold text-xl text-gray-400 overflow-hidden">
                                        {employee.photo_url ? <img src={employee.photo_url} alt="Foto" className="w-full h-full object-cover" /> : <>{employee.first_name[0]}{employee.last_name[0]}</>}
                                    </div>
                                    <div>
                                        <h3 className="font-bold text-lg text-gray-900">{employee.first_name} {employee.last_name}</h3>
                                        <span className="px-2 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">Activo</span>
                                    </div>
                                </div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                    <div className="bg-gray-50 rounded-lg p-2"><span className="text-gray-500">Horas</span><p className="font-bold">{Number(employee.hours_worked || 0).toFixed(1)} h</p></div>
                                    <div className="bg-gray-50 rounded-lg p-2"><span className="text-gray-500">Calificación</span><p className="font-bold">{employee.average_rating ? `${Number(employee.average_rating).toFixed(1)} / 5` : 'Sin datos'}</p></div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {isCreateModalOpen && (
                <div className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
                        <div className="p-6 border-b border-gray-100 flex justify-between items-center">
                            <h3 className="font-black text-xl text-gray-900">Agregar Personal</h3>
                            <button onClick={() => setIsCreateModalOpen(false)} className="text-gray-400 hover:text-gray-600">
                                <X className="w-6 h-6" />
                            </button>
                        </div>
                        <div className="p-6">
                            {errorMsg && (
                                <div className="mb-4 p-3 bg-red-50 text-red-600 rounded-lg text-sm">
                                    {errorMsg}
                                </div>
                            )}
                            <form onSubmit={handleCreateEmployee} className="space-y-3">
                                <div className="grid grid-cols-2 gap-3">
                                    <input required placeholder="Nombre" value={formData.first_name} onChange={e => setFormData({...formData, first_name: e.target.value})} className="border rounded-lg px-3 py-2" />
                                    <input required placeholder="Apellido" value={formData.last_name} onChange={e => setFormData({...formData, last_name: e.target.value})} className="border rounded-lg px-3 py-2" />
                                </div>
                                <input required type="email" placeholder="Correo" value={formData.email} onChange={e => setFormData({...formData, email: e.target.value})} className="w-full border rounded-lg px-3 py-2" />
                                <input required type="password" minLength={8} placeholder="Contraseña temporal" value={formData.password} onChange={e => setFormData({...formData, password: e.target.value})} className="w-full border rounded-lg px-3 py-2" />
                                <select required value={formData.role_id} onChange={e => setFormData({...formData, role_id: e.target.value})} className="w-full border rounded-lg px-3 py-2 bg-white"><option value="">Asignar rol...</option>{roles.map(role => <option key={role.id} value={role.id}>{role.name}</option>)}</select>
                                <button type="submit" className="w-full bg-gray-900 text-white py-3 rounded-xl font-bold">Crear cuenta de personal</button>
                            </form>
                        </div>

                        <div className="bg-gray-50 rounded-xl p-3 flex items-center justify-between border border-gray-200">
                            <span className="text-xs text-gray-500 truncate mr-2">{selectedQr}</span>
                            <button 
                                onClick={() => navigator.clipboard.writeText(selectedQr ?? '')}
                                className="text-xs font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1.5 rounded-lg"
                            >
                                Copiar
                            </button>
                        </div>
                        
                        <a 
                            href={selectedQr ?? undefined}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-4 block w-full bg-[#1A1A1A] text-white py-3 rounded-xl font-medium hover:bg-black transition-colors"
                        >
                            Abrir enlace para probar
                        </a>
                    </div>
                </div>
            )}

            {selectedQr && !isCreateModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="font-black text-gray-900">QR fijo de asistencia</h2>
                            <button onClick={() => setSelectedQr(null)} aria-label="Cerrar"><X className="h-5 w-5" /></button>
                        </div>
                        <img
                            src={`https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=${encodeURIComponent(selectedQr)}`}
                            alt="QR para marcar asistencia"
                            className="mx-auto h-64 w-64"
                        />
                        <p className="mt-3 text-sm text-gray-500">Imprime este QR y colócalo en el punto de ingreso. Cada marcación exige foto y ubicación.</p>
                        <div className="mt-4 flex gap-2">
                            <button onClick={() => navigator.clipboard.writeText(selectedQr)} className="flex-1 rounded-xl bg-blue-600 py-2 font-bold text-white">Copiar enlace</button>
                            <button onClick={() => window.print()} className="flex-1 rounded-xl bg-gray-900 py-2 font-bold text-white">Imprimir</button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
