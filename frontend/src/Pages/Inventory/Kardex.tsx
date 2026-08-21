import { Head } from '@inertiajs/react';
import { Search, Filter, History } from 'lucide-react';

export default function Kardex() {
  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Kárdex de Movimientos" />
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
              <History size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Kárdex Inmutable</h1>
              <p className="text-gray-500">Historial transaccional de movimientos de inventario.</p>
            </div>
          </div>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por referencia, SKU o tipo..." 
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-indigo-100 outline-none text-sm"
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
                <th className="px-6 py-4 font-medium">Fecha</th>
                <th className="px-6 py-4 font-medium">Depósito</th>
                <th className="px-6 py-4 font-medium">SKU (Variante)</th>
                <th className="px-6 py-4 font-medium">Tipo Movimiento</th>
                <th className="px-6 py-4 font-medium">Referencia</th>
                <th className="px-6 py-4 font-medium text-right">Costo Und.</th>
                <th className="px-6 py-4 font-medium text-right">Cant.</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              {/* Dummy row */}
              <tr className="hover:bg-gray-50 transition-colors">
                <td className="px-6 py-4 whitespace-nowrap text-gray-500">2026-07-20 09:00:00</td>
                <td className="px-6 py-4">Depósito Principal</td>
                <td className="px-6 py-4 font-mono">SKU-A100</td>
                <td className="px-6 py-4">
                  <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">
                    PURCHASE_RECEIPT
                  </span>
                </td>
                <td className="px-6 py-4 text-gray-500">Purchase/PO-001</td>
                <td className="px-6 py-4 text-right tabular-nums">Bs. 15.00</td>
                <td className="px-6 py-4 text-right font-medium text-emerald-600 tabular-nums">+100.00</td>
              </tr>
              <tr className="hover:bg-gray-50 transition-colors">
                <td className="px-6 py-4 whitespace-nowrap text-gray-500">2026-07-20 10:30:00</td>
                <td className="px-6 py-4">Depósito Principal</td>
                <td className="px-6 py-4 font-mono">SKU-A100</td>
                <td className="px-6 py-4">
                  <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700">
                    SALE_ISSUE
                  </span>
                </td>
                <td className="px-6 py-4 text-gray-500">Sale/FV-001</td>
                <td className="px-6 py-4 text-right tabular-nums">Bs. 15.00</td>
                <td className="px-6 py-4 text-right font-medium text-rose-600 tabular-nums">-10.00</td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  );
}
