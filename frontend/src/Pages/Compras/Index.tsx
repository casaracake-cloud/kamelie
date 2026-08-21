import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { ShoppingCart, PackageOpen, FileText } from 'lucide-react';

interface Props {
  kpis?: {
    ordenes_abiertas: number;
    recepciones_pendientes: number;
    total_comprado_mes: number;
  };
}

export default function ComprasIndex({ kpis }: Props) {
  const breadcrumbs = [
    { label: 'Compras' }
  ];

  const formatCurrency = (value: number | undefined) => {
    if (value === undefined) return '--';
    return new Intl.NumberFormat('es-BO', { style: 'currency', currency: 'BOB' }).format(value);
  };

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Compras" />
      <div className="max-w-7xl mx-auto p-4 sm:p-8">
        <h1 className="text-3xl font-bold text-gray-900 mb-2">Compras</h1>
        <p className="text-gray-500 mb-8">Pedidos a proveedores y recepciones de inventario.</p>
        
        {/* KPIs */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Órdenes Abiertas</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.ordenes_abiertas ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-teal-50 text-teal-600 rounded-full flex items-center justify-center">
              <ShoppingCart size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Recepciones Pendientes</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.recepciones_pendientes ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center">
              <PackageOpen size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Total Comprado (Mes)</p>
              <h3 className="text-2xl font-bold text-gray-900">{formatCurrency(kpis?.total_comprado_mes)}</h3>
            </div>
            <div className="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-full flex items-center justify-center">
              <FileText size={24} />
            </div>
          </div>
        </div>

        {/* Acciones Rápidas */}
        <h2 className="text-xl font-semibold text-gray-800 mb-4">Acciones Rápidas</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
          <Link href="/purchasing/orders/create" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-teal-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-teal-50 text-gray-600 group-hover:text-teal-600 rounded-2xl flex items-center justify-center transition-colors">
              <ShoppingCart size={28} />
            </div>
            <span className="font-medium text-gray-800">Nueva Compra</span>
          </Link>
          
          <Link href="/purchasing/orders" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-teal-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-teal-50 text-gray-600 group-hover:text-teal-600 rounded-2xl flex items-center justify-center transition-colors">
              <FileText size={28} />
            </div>
            <span className="font-medium text-gray-800">Historial de Órdenes</span>
          </Link>

          <Link href="/purchasing/receipts" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-teal-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-teal-50 text-gray-600 group-hover:text-teal-600 rounded-2xl flex items-center justify-center transition-colors">
              <PackageOpen size={28} />
            </div>
            <span className="font-medium text-gray-800">Recepciones</span>
          </Link>
        </div>
      </div>
    </Layout>
  );
}
