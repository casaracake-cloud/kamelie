import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { ChefHat, BookHeart, Activity } from 'lucide-react';

interface Props {
  kpis?: {
    ordenes_activas: number;
    produccion_dia: number;
    recetas_totales: number;
  };
}

export default function ProduccionIndex({ kpis }: Props) {
  const breadcrumbs = [
    { label: 'Producción' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Producción" />
      <div className="max-w-7xl mx-auto p-4 sm:p-8">
        <h1 className="text-3xl font-bold text-gray-900 mb-2">Cocina & Producción</h1>
        <p className="text-gray-500 mb-8">Órdenes de preparación y libro de recetas.</p>
        
        {/* KPIs */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Órdenes Activas</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.ordenes_activas ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-red-50 text-red-600 rounded-full flex items-center justify-center">
              <Activity size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Producción del Día</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.produccion_dia ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-orange-50 text-orange-600 rounded-full flex items-center justify-center">
              <ChefHat size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Recetas Totales</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.recetas_totales ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-pink-50 text-pink-600 rounded-full flex items-center justify-center">
              <BookHeart size={24} />
            </div>
          </div>
        </div>

        {/* Acciones Rápidas */}
        <h2 className="text-xl font-semibold text-gray-800 mb-4">Acciones Rápidas</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
          <Link href="/production/orders/create" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-orange-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-orange-50 text-gray-600 group-hover:text-orange-600 rounded-2xl flex items-center justify-center transition-colors">
              <ChefHat size={28} />
            </div>
            <span className="font-medium text-gray-800">Nueva Orden</span>
          </Link>
          
          <Link href="/production/orders" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-orange-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-orange-50 text-gray-600 group-hover:text-orange-600 rounded-2xl flex items-center justify-center transition-colors">
              <Activity size={28} />
            </div>
            <span className="font-medium text-gray-800">Historial de Órdenes</span>
          </Link>

          <Link href="/production/recipes" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-pink-500/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-pink-50 text-gray-600 group-hover:text-pink-600 rounded-2xl flex items-center justify-center transition-colors">
              <BookHeart size={28} />
            </div>
            <span className="font-medium text-gray-800">Recetas (BoM)</span>
          </Link>
        </div>
      </div>
    </Layout>
  );
}
