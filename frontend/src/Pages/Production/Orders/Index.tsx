import { Layout } from '@/Shared/Layout';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Play, Check, Factory, Clock } from "lucide-react";
import axios from 'axios';

export default function OrdersIndex() {
  const [orders, setOrders] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [warehouses, setWarehouses] = useState<any[]>([]);
  const [warehouseId, setWarehouseId] = useState('');

  useEffect(() => {
    Promise.all([axios.get('/api/v1/production/orders'), axios.get('/api/v1/production/warehouses')])
      .then(([ordersResponse, warehousesResponse]) => {
        setOrders(ordersResponse.data.data || []);
        setWarehouses(warehousesResponse.data || []);
        setWarehouseId(warehousesResponse.data?.[0]?.id || '');
        setLoading(false);
      });
  }, []);

  const refreshOrders = async () => {
    const response = await axios.get('/api/v1/production/orders');
    setOrders(response.data.data || []);
  };

  const confirmOrder = async (id: string) => {
    if (!warehouseId) return alert('Seleccione el almacén de producción.');
    try {
      await axios.post(`/api/v1/production/orders/${id}/confirm`, { warehouse_id: warehouseId });
      await refreshOrders();
    } catch (error: any) {
      alert(error.response?.data?.message || 'No se pudo reservar el stock.');
    }
  };

  const startOrder = async (id: string) => {
    try {
      await axios.post(`/api/v1/production/orders/${id}/start`);
      await refreshOrders();
    } catch (error: any) {
      alert(error.response?.data?.message || 'No se pudo iniciar la orden.');
    }
  };

  const completeOrder = async (order: any) => {
    if (!warehouseId) return alert('Seleccione el almacén de producción.');
    const actual = window.prompt('Cantidad realmente producida:', String(order.planned_quantity));
    if (actual === null) return;
    const scrap = window.prompt('Merma o desperdicio:', '0');
    if (scrap === null) return;
    try {
      await axios.post(`/api/v1/production/orders/${order.id}/complete`, {
        warehouse_id: warehouseId,
        actual_quantity: Number(actual),
        scrap_quantity: Number(scrap),
      });
      await refreshOrders();
    } catch (error: any) {
      alert(error.response?.data?.message || 'No se pudo completar la orden.');
    }
  };

  const getStatusColor = (status: string) => {
    switch(status) {
      case 'Draft': return 'bg-gray-100 text-gray-800';
      case 'Confirmed': return 'bg-blue-100 text-blue-800';
      case 'InProgress': return 'bg-yellow-100 text-yellow-800';
      case 'Done': return 'bg-green-100 text-green-800';
      case 'Cancelled': return 'bg-red-100 text-red-800';
      default: return 'bg-gray-100';
    }
  };

  const breadcrumbs = [
    { label: 'Cocina & Producción', url: '/produccion' },
    { label: 'Órdenes de Preparación' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Órdenes de Producción" />
      
      <div className="p-8 pb-8 flex-1 overflow-auto">
        <div className="flex justify-between items-center mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center">
              <Factory size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Órdenes de Producción</h1>
              <p className="text-gray-500">Controla el piso de fábrica y el consumo de materiales.</p>
            </div>
          </div>
          <Link href="/production/orders/create" className="px-4 py-2 bg-orange-600 text-white text-sm font-medium rounded-lg hover:bg-orange-700 transition-colors flex items-center gap-2 shadow-sm">
            <Factory size={18} />
            Nueva Orden
          </Link>
        </div>

        <div className="mb-6 bg-white border border-gray-100 rounded-xl p-4 flex items-center gap-3">
          <label className="text-sm font-semibold text-gray-700">Almacén para consumo y producción:</label>
          <select value={warehouseId} onChange={event => setWarehouseId(event.target.value)} className="border border-gray-200 rounded-lg px-3 py-2 text-sm">
            <option value="">Seleccionar almacén...</option>
            {warehouses.map(warehouse => <option key={warehouse.id} value={warehouse.id}>{warehouse.name}</option>)}
          </select>
        </div>

        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          {loading ? <p>Cargando...</p> : orders.map((order: any) => (
            <div key={order.id} className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 border-t-4 border-t-orange-500 hover:shadow-md transition-shadow">
              <div className="flex justify-between items-start mb-4">
                <h3 className="text-lg font-semibold flex items-center gap-2 text-gray-900">
                  <Factory className="h-5 w-5 text-gray-500" />
                  MO-{order.id.substring(0,6).toUpperCase()}
                </h3>
                <span className={`px-2 py-1 rounded-full text-xs font-medium ${getStatusColor(order.status)}`}>
                  {order.status}
                </span>
              </div>
              <p className="flex items-center text-sm text-gray-500 mb-4">
                <Clock className="mr-1 h-4 w-4" />
                Programado: {new Date(order.scheduled_date).toLocaleDateString()}
              </p>
              <div className="text-sm text-gray-600 space-y-2 mb-4 bg-gray-50 p-3 rounded-lg">
                <p><strong>Producto:</strong> {order.product?.name || order.product_id.substring(0,8)}</p>
                <p><strong>Receta v{order.bom_version}</strong></p>
                <div className="flex justify-between border-t border-gray-200 pt-2 mt-2">
                  <span>Plan: <strong>{order.planned_quantity}</strong></span>
                  <span>Real: <strong>{order.actual_quantity}</strong></span>
                </div>
              </div>
              <div className="grid grid-cols-1 gap-2">
                {order.status === 'Draft' && (
                  <button onClick={() => confirmOrder(order.id)} className="w-full py-2 bg-white border border-gray-200 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-50">
                    Confirmar (Reservar)
                  </button>
                )}
                {order.status === 'Confirmed' && (
                  <button onClick={() => startOrder(order.id)} className="w-full py-2 bg-yellow-600 text-white text-sm font-medium rounded-lg hover:bg-yellow-700 flex items-center justify-center gap-2">
                    <Play size={16} /> Iniciar
                  </button>
                )}
                {order.status === 'InProgress' && (
                  <button onClick={() => completeOrder(order)} className="w-full py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 flex items-center justify-center gap-2">
                    <Check size={16} /> Completar
                  </button>
                )}
              </div>
            </div>
          ))}
          {orders.length === 0 && !loading && (
            <div className="col-span-full flex flex-col items-center justify-center p-12 bg-white rounded-xl border border-dashed border-gray-300">
              <Factory className="h-12 w-12 text-gray-300 mb-4" />
              <h3 className="text-lg font-medium text-gray-900">No hay órdenes</h3>
              <p className="text-gray-500 text-center max-w-sm mt-1">
                Crea una Orden de Producción para comenzar a fabricar.
              </p>
            </div>
          )}
        </div>
      </div>
    </Layout>
  );
}
