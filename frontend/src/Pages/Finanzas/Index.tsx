import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { Wallet, DollarSign, Activity, FileText } from 'lucide-react';

interface Props {
  kpis?: {
    cajas_abiertas: number;
    ingresos_hoy: number;
    egresos_hoy: number;
  };
}

export default function FinanzasIndex({ kpis }: Props) {
  const breadcrumbs = [
    { label: 'Finanzas' }
  ];

  const formatCurrency = (value: number | undefined) => {
    if (value === undefined) return '--';
    return new Intl.NumberFormat('es-BO', { style: 'currency', currency: 'BOB' }).format(value);
  };

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Finanzas" />
      <div className="max-w-7xl mx-auto p-4 sm:p-8">
        <h1 className="text-3xl font-bold text-gray-900 mb-2">Finanzas</h1>
        <p className="text-gray-500 mb-8">Gestión de caja, ingresos, egresos y cuentas por cobrar/pagar.</p>
        
        {/* KPIs */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Cajas Abiertas</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.cajas_abiertas ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center">
              <Wallet size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Ingresos de Hoy</p>
              <h3 className="text-2xl font-bold text-green-600">{formatCurrency(kpis?.ingresos_hoy)}</h3>
            </div>
            <div className="w-12 h-12 bg-green-50 text-green-600 rounded-full flex items-center justify-center">
              <DollarSign size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Egresos de Hoy</p>
              <h3 className="text-2xl font-bold text-red-600">{formatCurrency(kpis?.egresos_hoy)}</h3>
            </div>
            <div className="w-12 h-12 bg-red-50 text-red-600 rounded-full flex items-center justify-center">
              <Activity size={24} />
            </div>
          </div>
        </div>

        {/* Acciones Rápidas */}
        <h2 className="text-xl font-semibold text-gray-800 mb-4">Acciones Rápidas</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
          <Link href="/cash/sessions" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-emerald-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-emerald-50 text-gray-600 group-hover:text-emerald-600 rounded-2xl flex items-center justify-center transition-colors">
              <Wallet size={28} />
            </div>
            <span className="font-medium text-gray-800">Caja Diaria</span>
          </Link>
          
          <button className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-emerald-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-emerald-50 text-gray-600 group-hover:text-emerald-600 rounded-2xl flex items-center justify-center transition-colors">
              <DollarSign size={28} />
            </div>
            <span className="font-medium text-gray-800">Cuentas por Cobrar</span>
          </button>

          <button className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-emerald-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-emerald-50 text-gray-600 group-hover:text-emerald-600 rounded-2xl flex items-center justify-center transition-colors">
              <FileText size={28} />
            </div>
            <span className="font-medium text-gray-800">Cuentas por Pagar</span>
          </button>
        </div>
      </div>
    </Layout>
  );
}
