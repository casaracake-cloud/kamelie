import { Head } from '@inertiajs/react';
import { Banknote, ArrowDownCircle, ArrowUpCircle, AlertCircle } from 'lucide-react';

export default function SessionDetails() {
  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Detalle de Sesión" />
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Sesión Activa - Caja Principal</h1>
            <p className="text-gray-500">Apertura: 20/07/2026 08:30 AM por Ariel Vargas</p>
          </div>
          <button className="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2 shadow-sm">
            <AlertCircle size={18} />
            Cerrar Caja
          </button>
        </div>

        <div className="grid grid-cols-3 gap-6 mb-8">
          <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <p className="text-sm font-medium text-gray-500 mb-1">Fondo de Apertura</p>
            <p className="text-3xl font-bold text-gray-900">Bs. 500,00</p>
          </div>
          <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
            <p className="text-sm font-medium text-gray-500 mb-1">Movimientos del Día</p>
            <p className="text-3xl font-bold text-green-600">+Bs. 750,00</p>
          </div>
          <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100 ring-2 ring-indigo-50">
            <p className="text-sm font-medium text-indigo-600 mb-1">Balance Esperado (Efectivo)</p>
            <p className="text-3xl font-bold text-gray-900">Bs. 1.250,00</p>
          </div>
        </div>

        <div className="flex gap-4 mb-6">
          <button className="px-4 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2 border border-gray-200">
            <ArrowUpCircle className="text-green-600" size={18} />
            Ingreso Manual
          </button>
          <button className="px-4 py-2 bg-white text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-2 border border-gray-200">
            <ArrowDownCircle className="text-red-600" size={18} />
            Egreso Manual
          </button>
        </div>

        <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
          <div className="p-4 border-b border-gray-100">
            <h3 className="font-semibold text-gray-900">Historial de Movimientos</h3>
          </div>
          <table className="w-full text-left border-collapse">
            <thead>
              <tr className="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">
                <th className="px-6 py-4 font-medium">Hora</th>
                <th className="px-6 py-4 font-medium">Tipo</th>
                <th className="px-6 py-4 font-medium">Método</th>
                <th className="px-6 py-4 font-medium">Referencia</th>
                <th className="px-6 py-4 font-medium text-right">Monto</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              <tr className="hover:bg-gray-50 transition-colors">
                <td className="px-6 py-4 text-gray-500">10:15 AM</td>
                <td className="px-6 py-4">
                  <span className="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700">
                    SaleIncome
                  </span>
                </td>
                <td className="px-6 py-4 text-gray-700 flex items-center gap-2">
                  <Banknote size={16} className="text-gray-400" />
                  Efectivo
                </td>
                <td className="px-6 py-4 text-indigo-600 hover:underline cursor-pointer">SO-000001</td>
                <td className="px-6 py-4 text-right tabular-nums font-medium text-green-600">+Bs. 2.400,00</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
