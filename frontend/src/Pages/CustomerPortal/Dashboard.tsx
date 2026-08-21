import { Head, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import { LogOut, Award, Star, History, ShoppingBag, Settings, ChevronRight, Home, User } from 'lucide-react';

interface Props {
  customer: any;
  loyalty: {
    balance: string;
    lifetime: string;
    tier: string;
    nextTier: any;
    transactions: any[];
  };
  customerAuth: any;
}

export default function Dashboard({ customer, loyalty }: Props) {
  const handleLogout = () => {
    router.post('/mi-cuenta/logout');
  };

  const getTierIcon = (tier: string) => {
    switch (tier) {
      case 'Bronce': return '🥉';
      case 'Plata': return '🥈';
      case 'Oro': return '🥇';
      case 'VIP': return '💎';
      default: return '🌟';
    }
  };

  return (
    <div className="min-h-screen bg-[#F5F5F7] font-sans pb-24 md:pb-12">
      <Head title="Mi Cuenta - Kamelie Rewards" />

      {/* Header */}
      <header className="bg-white/80 backdrop-blur-xl border-b border-gray-100 sticky top-0 z-40">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex justify-between items-center h-16">
            <div className="flex items-center gap-3">
              <div className="w-8 h-8 rounded-xl bg-gradient-to-br from-primary to-indigo-600 flex items-center justify-center">
                <Star className="w-4 h-4 text-white" />
              </div>
              <h1 className="text-xl font-bold text-gray-900 tracking-tight">Kamelie</h1>
            </div>
            
            <button
              onClick={handleLogout}
              className="hidden md:flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-gray-900 transition-colors"
            >
              <LogOut size={16} />
              Cerrar Sesión
            </button>
          </div>
        </div>
      </header>

      <main className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 mt-6 md:mt-8">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          className="mb-8"
        >
          <h2 className="text-3xl font-bold text-gray-900">Hola, {customer.name.split(' ')[0]} 👋</h2>
          <p className="text-gray-500 font-medium mt-1">Bienvenido a tu portal de beneficios</p>
        </motion.div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          {/* Main Points Card */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ delay: 0.1 }}
            className="md:col-span-2 bg-gradient-to-br from-gray-900 to-gray-800 rounded-[2.5rem] p-8 text-white shadow-2xl shadow-gray-900/20 relative overflow-hidden"
          >
            <div className="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full blur-3xl translate-x-1/3 -translate-y-1/3" />
            
            <div className="relative z-10">
              <div className="flex items-center justify-between mb-8">
                <div className="flex items-center gap-2 bg-white/10 backdrop-blur-md px-4 py-2 rounded-full border border-white/10">
                  <span className="text-xl">{getTierIcon(loyalty.tier)}</span>
                  <span className="font-bold tracking-wide">Nivel {loyalty.tier}</span>
                </div>
                <div className="text-white/60 font-medium text-sm">
                  Código: {customer.code}
                </div>
              </div>

              <div>
                <p className="text-white/60 font-medium mb-1">Tus Puntos Disponibles</p>
                <div className="flex items-baseline gap-2">
                  <span className="text-6xl font-extrabold tracking-tight">{parseFloat(loyalty.balance)}</span>
                  <span className="text-xl text-white/60 font-medium">pts</span>
                </div>
              </div>

              {loyalty.nextTier && (
                <div className="mt-8 pt-6 border-t border-white/10">
                  <div className="flex justify-between text-sm mb-2 font-medium">
                    <span className="text-white/60">Progreso a Nivel {loyalty.nextTier.name}</span>
                    <span>{parseFloat(loyalty.lifetime)} / {loyalty.nextTier.min_points} pts</span>
                  </div>
                  <div className="w-full h-2 bg-white/10 rounded-full overflow-hidden">
                    <motion.div 
                      initial={{ width: 0 }}
                      animate={{ width: `${Math.min(100, (parseFloat(loyalty.lifetime) / loyalty.nextTier.min_points) * 100)}%` }}
                      transition={{ duration: 1, delay: 0.5 }}
                      className="h-full bg-gradient-to-r from-primary to-indigo-400 rounded-full"
                    />
                  </div>
                </div>
              )}
            </div>
          </motion.div>

          {/* Quick Actions */}
          <div className="flex flex-col gap-4">
            <motion.button
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 0.2 }}
              className="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center justify-between group hover:shadow-md transition-all"
            >
              <div className="flex items-center gap-4">
                <div className="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                  <ShoppingBag size={24} />
                </div>
                <div className="text-left">
                  <h3 className="font-bold text-gray-900">Mis Compras</h3>
                  <p className="text-sm text-gray-500">Ver historial</p>
                </div>
              </div>
              <ChevronRight className="text-gray-300 group-hover:text-sky-600 transition-colors" />
            </motion.button>

            <motion.button
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 0.3 }}
              className="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center justify-between group hover:shadow-md transition-all"
            >
              <div className="flex items-center gap-4">
                <div className="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                  <Award size={24} />
                </div>
                <div className="text-left">
                  <h3 className="font-bold text-gray-900">Beneficios</h3>
                  <p className="text-sm text-gray-500">Ver recompensas</p>
                </div>
              </div>
              <ChevronRight className="text-gray-300 group-hover:text-amber-600 transition-colors" />
            </motion.button>
            
            <motion.button
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              transition={{ delay: 0.4 }}
              className="bg-white p-6 rounded-[2rem] shadow-sm border border-gray-100 flex items-center justify-between group hover:shadow-md transition-all"
            >
              <div className="flex items-center gap-4">
                <div className="w-12 h-12 rounded-2xl bg-gray-50 text-gray-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                  <Settings size={24} />
                </div>
                <div className="text-left">
                  <h3 className="font-bold text-gray-900">Ajustes</h3>
                  <p className="text-sm text-gray-500">Mi perfil</p>
                </div>
              </div>
              <ChevronRight className="text-gray-300 group-hover:text-gray-900 transition-colors" />
            </motion.button>
          </div>
        </div>

        {/* Recent Points Activity */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ delay: 0.5 }}
          className="mt-8 bg-white rounded-[2.5rem] p-8 shadow-sm border border-gray-100"
        >
          <div className="flex items-center gap-3 mb-6">
            <div className="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <History size={20} />
            </div>
            <h3 className="text-xl font-bold text-gray-900">Últimos Movimientos</h3>
          </div>

          {loyalty.transactions.length === 0 ? (
            <div className="text-center py-12 px-4 rounded-2xl bg-gray-50 border border-dashed border-gray-200">
              <Star className="w-12 h-12 text-gray-300 mx-auto mb-3" />
              <p className="text-gray-500 font-medium">Aún no tienes movimientos de puntos.</p>
              <p className="text-sm text-gray-400 mt-1">¡Haz tu primera compra para empezar a acumular!</p>
            </div>
          ) : (
            <div className="space-y-4">
              {loyalty.transactions.map((tx: any) => (
                <div key={tx.id} className="flex items-center justify-between p-4 rounded-2xl bg-gray-50 hover:bg-gray-100 transition-colors">
                  <div>
                    <p className="font-bold text-gray-900">{tx.description}</p>
                    <p className="text-sm text-gray-500">{new Date(tx.created_at).toLocaleDateString()}</p>
                  </div>
                  <div className={`font-bold text-lg ${tx.points >= 0 ? 'text-emerald-600' : 'text-red-500'}`}>
                    {tx.points >= 0 ? '+' : ''}{parseFloat(tx.points)} pts
                  </div>
                </div>
              ))}
            </div>
          )}
        </motion.div>
      </main>

      {/* Mobile Bottom Navigation Bar (App-like) */}
      <nav className="md:hidden fixed bottom-0 left-0 right-0 bg-white/90 backdrop-blur-xl border-t border-gray-200/60 pb-safe z-50">
        <div className="flex justify-around items-center h-16 px-2">
          <button className="flex flex-col items-center gap-1 p-2 text-primary">
            <Home size={22} className="fill-primary/20" />
            <span className="text-[10px] font-bold">Inicio</span>
          </button>
          <button className="flex flex-col items-center gap-1 p-2 text-gray-400 hover:text-gray-900 transition-colors">
            <ShoppingBag size={22} />
            <span className="text-[10px] font-medium">Compras</span>
          </button>
          <button className="flex flex-col items-center gap-1 p-2 text-gray-400 hover:text-gray-900 transition-colors relative">
            <Award size={22} />
            <span className="text-[10px] font-medium">Premios</span>
            <span className="absolute top-1 right-2 w-2 h-2 rounded-full bg-red-500" />
          </button>
          <button className="flex flex-col items-center gap-1 p-2 text-gray-400 hover:text-gray-900 transition-colors">
            <User size={22} />
            <span className="text-[10px] font-medium">Perfil</span>
          </button>
        </div>
      </nav>
    </div>
  );
}
