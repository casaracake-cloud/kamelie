import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { Wallet, Search, Filter, PlayCircle } from 'lucide-react';

export default function Sessions() {
  const breadcrumbs = [
    { label: 'Finanzas', url: '/finanzas' },
    { label: 'Caja Diaria' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Cajas y Sesiones" />
      
      <div className="p-8 pb-8 flex-1 overflow-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-green-100 text-green-700 flex items-center justify-center">
              <Wallet size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Sesiones de Caja</h1>
              <p className="text-gray-500">Gestión de efectivo, aperturas y cierres (Cash Management).</p>
            </div>
          </div>
          <button className="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2 shadow-sm">
            <PlayCircle size={18} />
            Abrir Caja
          </button>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por usuario o caja..." 
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-green-100 outline-none text-sm"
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
                <th className="px-6 py-4 font-medium">Caja</th>
                <th className="px-6 py-4 font-medium">Cajero (Apertura)</th>
                <th className="px-6 py-4 font-medium">Fecha Apertura</th>
                <th className="px-6 py-4 font-medium">Estado</th>
                <th className="px-6 py-4 font-medium text-right">Balance Esperado</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              <tr className="hover:bg-gray-50 transition-colors">
                <td className="px-6 py-4 font-medium text-gray-900">
                  <Link href="/cash/sessions/1" className="text-indigo-600 hover:underline">
                    Caja Principal - Suc. Centro
                  </Link>
                </td>
                <td className="px-6 py-4 text-gray-700">Ariel Vargas</td>
                <td className="px-6 py-4 text-gray-500">20/07/2026 08:30 AM</td>
                <td className="px-6 py-4">
                  <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700">
                    Open
                  </span>
                </td>
                <td className="px-6 py-4 text-right tabular-nums font-medium text-gray-900">Bs. 1.250,00</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </Layout>
  );
}
