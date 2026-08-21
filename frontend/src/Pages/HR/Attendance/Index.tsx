import { Head, Link } from '@inertiajs/react';
import { Clock, Search, ArrowLeft, CheckCircle2, XCircle, Star } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function Attendance() {
    const [attendances, setAttendances] = useState([]);
    const [searchQuery, setSearchQuery] = useState('');

    useEffect(() => {
        fetchAttendances();
    }, []);

    const fetchAttendances = async () => {
        try {
            const response = await axios.get('/api/v1/hr/attendance');
            setAttendances(response.data);
        } catch (error) {
            console.error('Error fetching attendances:', error);
        }
    };

    const filteredAttendances = attendances.filter((att: any) =>
        `${att.user?.first_name} ${att.user?.last_name}`.toLowerCase().includes(searchQuery.toLowerCase())
    );

    return (
        <div className="min-h-screen bg-gray-50/50">
            <Head title="Asistencias" />

            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {/* Header */}
                <div className="flex justify-between items-center mb-8">
                    <div className="flex items-center gap-4">
                        <Link href="/dashboard" className="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                            <ArrowLeft className="w-6 h-6 text-gray-600" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
                                <Clock className="w-6 h-6 text-[#1A1A1A]" />
                                Control de Asistencia
                            </h1>
                            <p className="text-gray-500 mt-1">
                                Monitorea los ingresos, salidas y puntualidad del personal
                            </p>
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
                    <div className="flex-1 relative">
                        <Search className="w-5 h-5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                        <input
                            type="text"
                            placeholder="Buscar por nombre..."
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                        />
                    </div>
                    <input 
                        type="date" 
                        className="px-4 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-black/5"
                    />
                </div>

                {/* Table */}
                <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left">
                            <thead>
                                <tr className="bg-gray-50/50 border-b border-gray-100">
                                    <th className="font-semibold text-gray-600 px-6 py-4">Empleado</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Fecha / Hora de Ingreso</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Hora de Salida</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4">Estado</th>
                                    <th className="font-semibold text-gray-600 px-6 py-4 text-right">Estrellas Ganadas</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {filteredAttendances.map((att: any) => (
                                    <tr key={att.id} className="hover:bg-gray-50/50 transition-colors">
                                        <td className="px-6 py-4">
                                            <div className="flex items-center gap-3">
                                                <div className="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-600">
                                                    {att.user?.first_name?.[0]}{att.user?.last_name?.[0]}
                                                </div>
                                                <span className="font-medium text-gray-900">
                                                    {att.user?.first_name} {att.user?.last_name}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 text-gray-600 font-medium">
                                            {new Date(att.check_in_time).toLocaleString()}
                                        </td>
                                        <td className="px-6 py-4 text-gray-500">
                                            {att.check_out_time ? new Date(att.check_out_time).toLocaleTimeString() : '--:--'}
                                        </td>
                                        <td className="px-6 py-4">
                                            {att.status === 'on_time' ? (
                                                <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700 border border-green-200">
                                                    <CheckCircle2 className="w-3.5 h-3.5" /> Puntual
                                                </span>
                                            ) : (
                                                <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-700 border border-red-200">
                                                    <XCircle className="w-3.5 h-3.5" /> Atraso
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4 text-right">
                                            <div className="flex items-center justify-end gap-1 font-bold text-amber-500">
                                                +{att.stars_earned} <Star className="w-4 h-4 fill-amber-500" />
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {filteredAttendances.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-6 py-8 text-center text-gray-500">
                                            No hay registros de asistencia para mostrar
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    );
}
