import { Head } from '@inertiajs/react';
import { ClipboardCheck, Search, Filter } from 'lucide-react';

export default function Receipts() {
  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Recepciones de Compra" />
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center">
              <ClipboardCheck size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Recepciones (Purchase Receipts)</h1>
              <p className="text-gray-500">Ingreso de mercadería y confirmación de albaranes.</p>
            </div>
          </div>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por número o PO asociada..." 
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
                <th className="px-6 py-4 font-medium">Número (PR)</th>
                <th className="px-6 py-4 font-medium">PO Asociada</th>
                <th className="px-6 py-4 font-medium">Depósito Destino</th>
                <th className="px-6 py-4 font-medium">Ref. Proveedor</th>
                <th className="px-6 py-4 font-medium">Estado</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              <tr className="hover:bg-gray-50 transition-colors">
                <td className="px-6 py-4 font-mono font-medium text-gray-900">PR-000001</td>
                <td className="px-6 py-4 font-mono text-indigo-600 hover:underline cursor-pointer">PO-000001</td>
                <td className="px-6 py-4 text-gray-700">Depósito Principal</td>
                <td className="px-6 py-4 text-gray-500">FAC-98212</td>
                <td className="px-6 py-4">
                  <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                    Confirmed
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
