import { Layout } from '@/Shared/Layout';
import { Head, Link, usePage } from '@inertiajs/react';
import { Archive, PackagePlus, PackageSearch, Tags } from 'lucide-react';

interface Props {
  kpis?: {
    total_products: number;
    low_stock: number;
    total_categories: number;
  };
}

export default function ProductosIndex({ kpis }: Props) {
  const { auth } = usePage<{ auth?: { permissions?: string[] } }>().props;
  const canManageCatalog = auth?.permissions?.includes('catalog.manage') ?? false;

  return (
    <Layout breadcrumbs={[{ label: 'Productos' }]}>
      <Head title="Productos" />
      <div className="max-w-7xl mx-auto p-4 sm:p-8">
        <h1 className="text-3xl font-bold text-gray-900 mb-2">Productos</h1>
        <p className="text-gray-500 mb-8">
          {canManageCatalog ? 'Catálogo, precios, categorías e inventario.' : 'Consulta existencias y registra el stock recibido.'}
        </p>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
          <Metric label="Total Productos" value={kpis?.total_products ?? '--'} icon={<PackageSearch size={24} />} iconClass="bg-indigo-50 text-indigo-600" />
          <Metric label="Bajo Stock" value={kpis?.low_stock ?? '--'} icon={<Archive size={24} />} iconClass="bg-red-50 text-red-600" />
          <Metric label="Categorías" value={kpis?.total_categories ?? '--'} icon={<Tags size={24} />} iconClass="bg-emerald-50 text-emerald-600" />
        </div>

        <h2 className="text-xl font-semibold text-gray-800 mb-4">Acciones rápidas</h2>
        <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
          <Action href="/inventory/stock" label="Registrar / ajustar stock" icon={<Archive size={28} />} />

          {canManageCatalog && <>
            <Action href="/catalog" label="Catálogo" icon={<PackageSearch size={28} />} />
            <Action href="/catalog/products" label="Nuevo producto" icon={<PackagePlus size={28} />} />
            <Action href="/catalog/categories" label="Categorías" icon={<Tags size={28} />} />
          </>}
        </div>
      </div>
    </Layout>
  );
}

function Metric({ label, value, icon, iconClass }: { label: string; value: number | string; icon: React.ReactNode; iconClass: string }) {
  return (
    <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between">
      <div><p className="text-sm font-medium text-gray-500 mb-1">{label}</p><h3 className="text-2xl font-bold text-gray-900">{value}</h3></div>
      <div className={`w-12 h-12 rounded-full flex items-center justify-center ${iconClass}`}>{icon}</div>
    </div>
  );
}

function Action({ href, label, icon }: { href: string; label: string; icon: React.ReactNode }) {
  return (
    <Link href={href} className="group bg-white p-6 rounded-2xl border border-gray-100 hover:border-primary/30 hover:shadow-md transition-all flex flex-col items-center justify-center gap-3">
      <div className="w-14 h-14 bg-gray-50 group-hover:bg-primary/10 text-gray-600 group-hover:text-primary rounded-2xl flex items-center justify-center transition-colors">{icon}</div>
      <span className="font-medium text-gray-800 text-center">{label}</span>
    </Link>
  );
}
