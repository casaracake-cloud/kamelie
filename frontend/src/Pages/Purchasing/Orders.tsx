import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { ShoppingCart, Search, Plus, Filter, Package } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function Orders() {
  const [orders, setOrders] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    axios.get('/api/v1/purchasing/orders')
      .then(res => {
        setOrders(res.data.data || []);
        setLoading(false);
      });
  }, []);

  const breadcrumbs = [
    { label: 'Compras', url: '/compras' },
    { label: 'Pedidos a Proveedores' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Órdenes de Compra" />
      
      <div className="p-8 pb-8 flex-1 overflow-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
              <ShoppingCart size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Órdenes de Compra</h1>
              <p className="text-gray-500">Gestión de abastecimiento (Purchase Orders).</p>
            </div>
          </div>
          <Link href="/purchasing/orders/create" className="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors flex items-center gap-2 shadow-sm">
            <Plus size={18} />
            Nueva PO
          </Link>
        </div>

        {/* Filters bar */}
        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por número o proveedor..." 
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-blue-100 outline-none text-sm"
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
                <th className="px-6 py-4 font-medium">Número</th>
                <th className="px-6 py-4 font-medium">Proveedor ID</th>
                <th className="px-6 py-4 font-medium">Estado</th>
                <th className="px-6 py-4 font-medium">Líneas</th>
                <th className="px-6 py-4 font-medium text-right">Monto Total</th>
              </tr>
            </thead>
            <tbody className="text-sm divide-y divide-gray-100">
              {loading ? (
                <tr>
                  <td colSpan={5} className="px-6 py-8 text-center text-gray-400">Cargando órdenes...</td>
                </tr>
              ) : orders.length === 0 ? (
                <tr>
                  <td colSpan={5} className="px-6 py-12 text-center text-gray-400">
                    <div className="flex flex-col items-center justify-center">
                      <Package className="h-12 w-12 text-gray-300 mb-4" />
                      <p>No hay órdenes de compra registradas.</p>
                    </div>
                  </td>
                </tr>
              ) : (
                orders.map((order: any) => (
                  <tr key={order.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-6 py-4 font-mono font-medium text-gray-900">{order.number}</td>
                    <td className="px-6 py-4 text-gray-700">{order.supplier_id.substring(0,8)}...</td>
                    <td className="px-6 py-4">
                      <span className={`inline-flex items-center px-2 py-1 rounded-full text-xs font-medium ${order.status === 'Draft' ? 'bg-amber-50 text-amber-700' : 'bg-green-50 text-green-700'}`}>
                        {order.status}
                      </span>
                    </td>
                    <td className="px-6 py-4 text-gray-500">{order.lines?.length || 0} ítems</td>
                    <td className="px-6 py-4 text-right tabular-nums font-medium text-gray-900">Bs. {order.total_amount}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </Layout>
  );
}
