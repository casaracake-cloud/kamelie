import { Head } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Banknote, FileText, CheckCircle, AlertCircle, ArrowUpRight } from 'lucide-react';

export default function Receivables() {
  const [receivables, setReceivables] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch('/api/v1/finance/receivables')
      .then(res => res.json())
      .then(data => {
        setReceivables(data.data || []);
        setLoading(false);
      })
      .catch(() => setLoading(false));
  }, []);

  const handlePay = async (id: string, due: number) => {
    const amount = prompt(`¿Cuánto desea abonar? (Deuda total: Bs. ${due})`, due.toString());
    if (!amount) return;

    try {
      const res = await fetch(`/api/v1/finance/receivables/${id}/pay`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ amount: parseFloat(amount) })
      });
      if (res.ok) {
        alert('Pago aplicado correctamente');
        window.location.reload();
      } else {
        alert('Error al aplicar el pago');
      }
    } catch (e) {
      alert('Error de red al aplicar pago');
    }
  };

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Cuentas por Cobrar (CxC)" />
      
      <div className="max-w-6xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
              <Banknote size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Cuentas por Cobrar (CxC)</h1>
              <p className="text-gray-500">Gestión de cartera y cobranza de clientes.</p>
            </div>
          </div>
          <button className="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shadow-sm flex items-center gap-2">
            <ArrowUpRight size={16} />
            Registrar Cobro Manual
          </button>
        </div>

        {loading ? (
          <p className="text-gray-500">Cargando cartera...</p>
        ) : receivables.length === 0 ? (
          <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <CheckCircle className="mx-auto h-12 w-12 text-green-400 mb-4" />
            <h3 className="text-lg font-medium text-gray-900 mb-2">Cartera sana</h3>
            <p className="text-gray-500 mb-6">No hay cuentas por cobrar pendientes en este momento.</p>
          </div>
        ) : (
          <div className="bg-white border border-gray-100 rounded-xl shadow-sm overflow-hidden">
            <table className="min-w-full divide-y divide-gray-200">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cliente</th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimiento</th>
                  <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                  <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Abonado</th>
                  <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo</th>
                  <th className="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                  <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
              </thead>
              <tbody className="bg-white divide-y divide-gray-200">
                {receivables.map((rec) => {
                  const isOverdue = new Date(rec.due_date) < new Date() && rec.status !== 'Paid';
                  return (
                    <tr key={rec.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="flex items-center gap-2">
                          <FileText size={16} className="text-gray-400" />
                          <div className="text-sm font-medium text-gray-900">{rec.customer_name}</div>
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className={`text-sm flex items-center gap-1 ${isOverdue ? 'text-red-600 font-semibold' : 'text-gray-500'}`}>
                          {isOverdue && <AlertCircle size={14} />}
                          {rec.due_date}
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">Bs. {rec.amount_total}</td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-green-600 text-right">Bs. {rec.amount_paid}</td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 text-right">Bs. {rec.amount_due}</td>
                      <td className="px-6 py-4 whitespace-nowrap text-center">
                        <span className={`px-2.5 py-1 rounded-full text-xs font-semibold ${
                          rec.status === 'Paid' ? 'bg-green-100 text-green-700' :
                          rec.status === 'PartiallyPaid' ? 'bg-amber-100 text-amber-700' :
                          'bg-blue-100 text-blue-700'
                        }`}>
                          {rec.status}
                        </span>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        {rec.status !== 'Paid' && (
                          <button onClick={() => handlePay(rec.id, rec.amount_due)} className="text-blue-600 hover:text-blue-900 bg-blue-50 px-3 py-1 rounded-md">
                            Aplicar Pago
                          </button>
                        )}
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
