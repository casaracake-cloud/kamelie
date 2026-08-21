import { Head, useForm } from '@inertiajs/react';
import { Layout } from '../../Shared/Layout';
import { Users, Search, TrendingUp, User } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';
import { useState } from 'react';

interface Account {
  id: string;
  points_balance: string;
  lifetime_points: string;
  tier: string;
  customer: {
    name: string;
    email: string;
    code: string;
  };
}

interface Props {
  accounts: {
    data: Account[];
    links: any[];
  };
}

export default function LoyaltyAccounts({ accounts }: Props) {
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedAccount, setSelectedAccount] = useState<Account | null>(null);

  const { data, setData, post, processing, reset } = useForm({
    points: '',
    description: ''
  });

  const handleAdjust = (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedAccount) return;

    post(`/loyalty/accounts/${selectedAccount.id}/adjust`, {
      onSuccess: () => {
        setSelectedAccount(null);
        reset();
      }
    });
  };

  const filteredAccounts = accounts.data.filter(acc => 
    acc.customer.name.toLowerCase().includes(searchTerm.toLowerCase()) || 
    acc.customer.code.toLowerCase().includes(searchTerm.toLowerCase()) ||
    acc.customer.email.toLowerCase().includes(searchTerm.toLowerCase())
  );

  return (
    <Layout>
      <Head title="Cuentas de Fidelización" />

      <div className="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div className="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
          <div>
            <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
              <Users className="w-6 h-6 text-gray-500" />
              Cuentas de Clientes
            </h1>
            <p className="mt-1 text-sm text-gray-500">
              Administra los puntos y niveles de tus clientes.
            </p>
          </div>
          
          <div className="relative w-full sm:w-auto">
            <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
              <Search className="h-5 w-5 text-gray-400" />
            </div>
            <input
              type="text"
              placeholder="Buscar cliente..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              className="block w-full sm:w-80 pl-10 pr-3 py-2 border border-gray-300 rounded-xl leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-primary focus:border-primary sm:text-sm transition-all"
            />
          </div>
        </div>

        <motion.div 
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
        >
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-gray-200">
              <thead className="bg-gray-50">
                <tr>
                  <th scope="col" className="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Cliente
                  </th>
                  <th scope="col" className="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Nivel
                  </th>
                  <th scope="col" className="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Saldo Actual
                  </th>
                  <th scope="col" className="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Puntos Históricos
                  </th>
                  <th scope="col" className="relative px-6 py-4">
                    <span className="sr-only">Acciones</span>
                  </th>
                </tr>
              </thead>
              <tbody className="bg-white divide-y divide-gray-200">
                {filteredAccounts.map((account) => (
                  <tr key={account.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="flex items-center">
                        <div className="flex-shrink-0 h-10 w-10 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                          <User className="h-5 w-5 text-gray-500" />
                        </div>
                        <div className="ml-4">
                          <div className="text-sm font-bold text-gray-900">{account.customer.name}</div>
                          <div className="text-sm text-gray-500">{account.customer.code} • {account.customer.email}</div>
                        </div>
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <span className={`px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ${
                        account.tier === 'Bronce' ? 'bg-amber-50 text-amber-800 border border-amber-200' :
                        account.tier === 'Plata' ? 'bg-gray-100 text-gray-800 border border-gray-300' :
                        account.tier === 'Oro' ? 'bg-yellow-50 text-yellow-800 border border-yellow-200' :
                        'bg-purple-50 text-purple-800 border border-purple-200'
                      }`}>
                        {account.tier}
                      </span>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm font-bold text-gray-900 flex items-center gap-1">
                        {parseFloat(account.points_balance)} <span className="text-gray-400 font-normal">pts</span>
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm text-gray-500 flex items-center gap-1">
                        {parseFloat(account.lifetime_points)} pts
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                      <button
                        onClick={() => setSelectedAccount(account)}
                        className="text-primary hover:text-primary-hover bg-primary/5 hover:bg-primary/10 px-4 py-2 rounded-lg transition-colors inline-flex items-center gap-2"
                      >
                        <TrendingUp className="w-4 h-4" />
                        Ajustar
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </motion.div>
      </div>

      {/* Adjust Points Modal */}
      <AnimatePresence>
        {selectedAccount && (
          <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="absolute inset-0 bg-gray-900/40 backdrop-blur-sm"
              onClick={() => setSelectedAccount(null)}
            />
            
            <motion.div
              initial={{ opacity: 0, scale: 0.95, y: 20 }}
              animate={{ opacity: 1, scale: 1, y: 0 }}
              exit={{ opacity: 0, scale: 0.95, y: 20 }}
              className="relative bg-white rounded-3xl shadow-2xl p-8 w-full max-w-md overflow-hidden"
            >
              <div className="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full blur-2xl translate-x-1/2 -translate-y-1/2" />
              
              <div className="relative">
                <h3 className="text-2xl font-bold text-gray-900 mb-1">Ajustar Puntos</h3>
                <p className="text-sm text-gray-500 mb-6">
                  Cliente: <span className="font-bold text-gray-900">{selectedAccount.customer.name}</span>
                </p>

                <form onSubmit={handleAdjust} className="space-y-5">
                  <div>
                    <label className="block text-sm font-semibold text-gray-700 mb-1">
                      Puntos (Usa - para restar)
                    </label>
                    <input
                      type="number"
                      required
                      step="0.01"
                      value={data.points}
                      onChange={e => setData('points', e.target.value)}
                      className="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all text-gray-900 font-medium"
                      placeholder="Ej: 100 o -50"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-semibold text-gray-700 mb-1">
                      Motivo del Ajuste
                    </label>
                    <input
                      type="text"
                      required
                      value={data.description}
                      onChange={e => setData('description', e.target.value)}
                      className="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all text-gray-900"
                      placeholder="Ej: Regalo por inconveniente"
                    />
                  </div>

                  <div className="pt-2 flex gap-3">
                    <button
                      type="button"
                      onClick={() => setSelectedAccount(null)}
                      className="flex-1 px-4 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold rounded-xl transition-colors"
                    >
                      Cancelar
                    </button>
                    <button
                      type="submit"
                      disabled={processing}
                      className="flex-1 px-4 py-3 bg-primary hover:bg-primary-hover text-white font-bold rounded-xl shadow-sm shadow-primary/20 transition-all disabled:opacity-50"
                    >
                      {processing ? 'Guardando...' : 'Aplicar Ajuste'}
                    </button>
                  </div>
                </form>
              </div>
            </motion.div>
          </div>
        )}
      </AnimatePresence>
    </Layout>
  );
}
