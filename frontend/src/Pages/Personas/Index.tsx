import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { Users, UserPlus, Search, Star, Truck } from 'lucide-react';
import { motion } from 'framer-motion';

interface Props {
  kpis?: {
    total_customers: number;
    vip_customers: number;
    total_suppliers: number;
  };
}

export default function PersonasIndex({ kpis }: Props) {
  const breadcrumbs = [
    { label: 'Personas' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Personas" />
      <div className="max-w-7xl mx-auto p-4 sm:p-8">
        <h1 className="text-3xl font-bold text-gray-900 mb-2">Personas</h1>
        <p className="text-gray-500 mb-8">Gestiona tus clientes, proveedores y personal desde un solo lugar.</p>
        
        {/* KPIs */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Total Clientes</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.total_customers ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center">
              <Users size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Clientes VIP</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.vip_customers ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center">
              <Star size={24} />
            </div>
          </div>
          <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500 mb-1">Total Proveedores</p>
              <h3 className="text-2xl font-bold text-gray-900">{kpis?.total_suppliers ?? '--'}</h3>
            </div>
            <div className="w-12 h-12 bg-green-50 text-green-600 rounded-full flex items-center justify-center">
              <Truck size={24} />
            </div>
          </div>
        </div>

        {/* Acciones Rápidas */}
        <h2 className="text-xl font-semibold text-gray-800 mb-4">Acciones Rápidas</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
          <Link href="/customers" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-primary/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-primary/10 text-gray-600 group-hover:text-primary rounded-2xl flex items-center justify-center transition-colors">
              <Search size={28} />
            </div>
            <span className="font-medium text-gray-800">Directorio de Clientes</span>
          </Link>
          
          <Link href="/customers?create=1" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-primary/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-primary/10 text-gray-600 group-hover:text-primary rounded-2xl flex items-center justify-center transition-colors">
              <UserPlus size={28} />
            </div>
            <span className="font-medium text-gray-800">Nuevo Cliente</span>
          </Link>
          
          <Link href="/suppliers" className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-primary/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
            <div className="w-14 h-14 bg-gray-50 group-hover:bg-primary/10 text-gray-600 group-hover:text-primary rounded-2xl flex items-center justify-center transition-colors">
              <Truck size={28} />
            </div>
            <span className="font-medium text-gray-800">Proveedores</span>
          </Link>
        </div>
      </div>
    </Layout>
  );
}
