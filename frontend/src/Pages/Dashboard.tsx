import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import type { Variants } from 'framer-motion';
import {
  LayoutDashboard, Users, Package, ShoppingCart, Truck, 
  Tag, LogOut, PackageSearch, Wallet,
  TrendingUp, AlertTriangle, PackageOpen,
  ChefHat, UserSquare2,
  ReceiptText, LineChart, Cpu, Bot, KeySquare, Building2, BookHeart, Menu, X
} from 'lucide-react';
import { Layout } from '../Shared/Layout';
import {
  AreaChart, Area, XAxis, YAxis, CartesianGrid, Tooltip as RechartsTooltip, ResponsiveContainer,
  BarChart, Bar, PieChart, Pie, Cell, Legend
} from 'recharts';

// Mock theme from backend to show SaaS multi-tenant capability
const companyTheme = {
  // A sleek warm "pastry" primary color overriding the default indigo
  primary: '28 90% 50%', // #f97316 (orange-500)
};

export default function Dashboard() {
  const [kpis, setKpis] = useState<any>({});
  const [loading, setLoading] = useState(true);
  const [period, setPeriod] = useState('Semanal'); // Diario, Semanal, Mensual, Anual
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);

  useEffect(() => {
    fetch('/api/v1/dashboard/metrics')
      .then(res => res.json())
      .then(data => {
        setKpis(data);
        setLoading(false);
      })
      .catch(err => {
        console.error(err);
        setLoading(false);
      });
  }, [period]);

  const COLORS = ['#f97316', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899', '#f59e0b'];

  // Framer Motion variants
  const containerVariants: Variants = {
    hidden: { opacity: 0 },
    show: {
      opacity: 1,
      transition: { staggerChildren: 0.05 }
    }
  };

  const itemVariants: Variants = {
    hidden: { opacity: 0, y: 10 },
    show: { opacity: 1, y: 0, transition: { type: "spring", stiffness: 300, damping: 24 } }
  };

  return (
    <Layout>
      {/* Injecting Tenant Theme */}
      <style dangerouslySetInnerHTML={{__html: `
        :root {
          --primary: ${companyTheme.primary};
        }
      `}} />

        {/* Content Area */}
        <div className="p-8 flex-1 overflow-auto relative">
          {/* Subtle background glow effect */}
          <div className="absolute top-0 left-0 w-full h-96 bg-gradient-to-b from-primary/5 to-transparent -z-10 pointer-events-none rounded-t-3xl" />

          <Head title="Dashboard" />
          
          <motion.div 
            initial={{ opacity: 0, y: -20 }}
            animate={{ opacity: 1, y: 0 }}
            className="flex justify-between items-center mb-8"
          >
            <h2 className="text-2xl font-bold text-gray-900 tracking-tight">Métricas de Rendimiento</h2>
            <p className="text-sm font-medium text-gray-400">Última actualización: Al instante</p>
          </motion.div>

          {loading ? (
            <div className="animate-pulse space-y-6">
              <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
                {[1,2,3,4].map(i => <div key={i} className="h-32 bg-gray-200/50 rounded-2xl"></div>)}
              </div>
            </div>
          ) : (
            <motion.div variants={containerVariants} initial="hidden" animate="show">
              {/* Top Row KPIs */}
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shadow-inner">
                    <TrendingUp size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Ventas ({period})</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">Bs. {Number(kpis.today_sales || 0).toLocaleString()}</p>
                  </div>
                </motion.div>
                
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-inner">
                    <Tag size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Pedidos Totales</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">{kpis.orders_count || 0}</p>
                  </div>
                </motion.div>
                
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shadow-inner">
                    <Users size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Ticket Promedio</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">Bs. {Number(kpis.average_ticket || 0).toLocaleString()}</p>
                  </div>
                </motion.div>

                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-inner">
                    <Wallet size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Cajas Abiertas</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">{kpis.open_cash_sessions || 0}</p>
                  </div>
                </motion.div>
              </div>

              {/* Charts Row */}
              <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                {/* Ingresos Chart */}
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-8 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <h3 className="text-lg font-bold text-gray-800 mb-6 tracking-tight">Ingresos de los últimos 7 días</h3>
                  <div className="h-72 w-full">
                    <ResponsiveContainer width="100%" height="100%">
                      <AreaChart data={kpis.sales_trend && kpis.sales_trend.length > 0 ? kpis.sales_trend : []} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                        <defs>
                          <linearGradient id="colorVentas" x1="0" y1="0" x2="0" y2="1">
                            {/* Uses primary color variable dynamically */}
                            <stop offset="5%" stopColor="hsl(var(--primary))" stopOpacity={0.3}/>
                            <stop offset="95%" stopColor="hsl(var(--primary))" stopOpacity={0}/>
                          </linearGradient>
                        </defs>
                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                        <XAxis dataKey="name" axisLine={false} tickLine={false} tick={{ fontSize: 13, fill: '#94a3b8', fontWeight: 500 }} dy={10} />
                        <YAxis axisLine={false} tickLine={false} tick={{ fontSize: 13, fill: '#94a3b8', fontWeight: 500 }} />
                        <RechartsTooltip 
                          contentStyle={{ borderRadius: '16px', border: 'none', boxShadow: '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)', backgroundColor: 'rgba(255,255,255,0.95)', backdropFilter: 'blur(8px)' }}
                          formatter={(value) => [`Bs. ${value}`, 'Ventas']}
                        />
                        <Area type="monotone" dataKey="ventas" stroke="hsl(var(--primary))" strokeWidth={4} fillOpacity={1} fill="url(#colorVentas)" />
                      </AreaChart>
                    </ResponsiveContainer>
                  </div>
                </motion.div>

                {/* Canal de Ventas */}
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-8 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <h3 className="text-lg font-bold text-gray-800 mb-6 tracking-tight">Ventas por Canal</h3>
                  <div className="h-72 w-full">
                    <ResponsiveContainer width="100%" height="100%">
                      <PieChart>
                        <Pie
                          data={kpis.sales_by_channel && kpis.sales_by_channel.length > 0 ? kpis.sales_by_channel : [{name: 'Sin datos', value: 1}]}
                          cx="50%"
                          cy="50%"
                          innerRadius={60}
                          outerRadius={90}
                          paddingAngle={5}
                          dataKey="value"
                        >
                          {(kpis.sales_by_channel || [{name: 'Sin datos'}]).map((entry: any, index: number) => (
                            <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                          ))}
                        </Pie>
                        <RechartsTooltip 
                          formatter={(value) => [`Bs. ${Number(value).toLocaleString()}`, 'Total']}
                          contentStyle={{ borderRadius: '12px', border: 'none', boxShadow: '0 4px 6px -1px rgb(0 0 0 / 0.1)' }}
                        />
                        <Legend verticalAlign="bottom" height={36} iconType="circle" />
                      </PieChart>
                    </ResponsiveContainer>
                  </div>
                </motion.div>

                {/* Origen Publicidad */}
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-8 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <h3 className="text-lg font-bold text-gray-800 mb-6 tracking-tight">Ventas por Origen Publicidad</h3>
                  <div className="h-72 w-full">
                    <ResponsiveContainer width="100%" height="100%">
                      <PieChart>
                        <Pie
                          data={kpis.sales_by_advertising && kpis.sales_by_advertising.length > 0 ? kpis.sales_by_advertising : [{name: 'Sin datos', value: 1}]}
                          cx="50%"
                          cy="50%"
                          innerRadius={60}
                          outerRadius={90}
                          paddingAngle={5}
                          dataKey="value"
                        >
                          {(kpis.sales_by_advertising || [{name: 'Sin datos'}]).map((entry: any, index: number) => (
                            <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                          ))}
                        </Pie>
                        <RechartsTooltip 
                          formatter={(value) => [`Bs. ${Number(value).toLocaleString()}`, 'Total']}
                          contentStyle={{ borderRadius: '12px', border: 'none', boxShadow: '0 4px 6px -1px rgb(0 0 0 / 0.1)' }}
                        />
                        <Legend verticalAlign="bottom" height={36} iconType="circle" />
                      </PieChart>
                    </ResponsiveContainer>
                  </div>
                </motion.div>

                {/* Medio de Pago */}
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-8 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <h3 className="text-lg font-bold text-gray-800 mb-6 tracking-tight">Ventas por Método de Pago</h3>
                  <div className="h-72 w-full">
                    <ResponsiveContainer width="100%" height="100%">
                      <PieChart>
                        <Pie
                          data={kpis.sales_by_payment_method && kpis.sales_by_payment_method.length > 0 ? kpis.sales_by_payment_method : [{name: 'Sin datos', value: 1}]}
                          cx="50%"
                          cy="50%"
                          innerRadius={60}
                          outerRadius={90}
                          paddingAngle={5}
                          dataKey="value"
                        >
                          {(kpis.sales_by_payment_method || [{name: 'Sin datos'}]).map((entry: any, index: number) => (
                            <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                          ))}
                        </Pie>
                        <RechartsTooltip 
                          formatter={(value) => [`Bs. ${Number(value).toLocaleString()}`, 'Total']}
                          contentStyle={{ borderRadius: '12px', border: 'none', boxShadow: '0 4px 6px -1px rgb(0 0 0 / 0.1)' }}
                        />
                        <Legend verticalAlign="bottom" height={36} iconType="circle" />
                      </PieChart>
                    </ResponsiveContainer>
                  </div>
                </motion.div>

                {/* Top Productos */}
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-8 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <h3 className="text-lg font-bold text-gray-800 mb-6 tracking-tight">Top Productos Vendidos</h3>
                  <div className="h-72 w-full">
                    <ResponsiveContainer width="100%" height="100%">
                      <BarChart data={kpis.top_products && kpis.top_products.length > 0 ? kpis.top_products : []} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                        <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                        <XAxis dataKey="name" axisLine={false} tickLine={false} tick={{ fontSize: 12, fill: '#94a3b8' }} dy={10} />
                        <YAxis axisLine={false} tickLine={false} tick={{ fontSize: 12, fill: '#94a3b8' }} />
                        <RechartsTooltip 
                          contentStyle={{ borderRadius: '16px', border: 'none', boxShadow: '0 10px 15px -3px rgba(0, 0, 0, 0.1)' }}
                          formatter={(value) => [`${value} unid.`, 'Vendidos']}
                        />
                        <Bar dataKey="cantidad" fill="hsl(var(--primary))" radius={[4, 4, 0, 0]} barSize={40}>
                          {
                            (kpis.top_products || []).map((entry: any, index: number) => (
                              <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                            ))
                          }
                        </Bar>
                      </BarChart>
                    </ResponsiveContainer>
                  </div>
                </motion.div>
              </div>

              {/* Second Row KPIs */}
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shadow-inner">
                    <AlertTriangle size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Insumos Críticos</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">{kpis.critical_stock || 0}</p>
                  </div>
                </motion.div>
                
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-inner">
                    <PackageOpen size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Valor Inventario</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">Bs. {Number(kpis.inventory_valuation || 0).toLocaleString()}</p>
                  </div>
                </motion.div>
                
                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center shadow-inner">
                    <ShoppingCart size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Pedidos Especiales</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">{kpis.pending_sales_orders || 0}</p>
                  </div>
                </motion.div>

                <motion.div variants={itemVariants} className="bg-white/80 backdrop-blur-sm rounded-2xl shadow-sm border border-gray-100/50 p-6 flex items-center gap-5 hover:shadow-lg hover:shadow-primary/5 transition-all duration-300">
                  <div className="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center shadow-inner">
                    <ChefHat size={26} strokeWidth={2.5} />
                  </div>
                  <div>
                    <p className="text-sm text-gray-500 font-semibold mb-1">Órdenes de Cocina</p>
                    <p className="text-3xl font-bold text-gray-900 tracking-tight">{kpis.pending_production_orders || 0}</p>
                  </div>
                </motion.div>
              </div>
            </motion.div>
          )}
        </div>
    </Layout>
  );
}
