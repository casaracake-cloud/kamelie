import { Head, useForm, router } from '@inertiajs/react';
import { Layout } from '../../Shared/Layout';
import { Plus, Trash2, Calendar, Percent, Gift, AlertCircle } from 'lucide-react';
import { motion } from 'framer-motion';

interface Rule {
  id: string;
  name: string;
  type: string;
  multiplier: string;
  bonus_points: string;
  starts_at: string | null;
  ends_at: string | null;
}

interface Props {
  program: any;
  rules: Rule[];
}

export default function LoyaltyRules({ program, rules }: Props) {
  const { data, setData, post, processing, reset } = useForm({
    program_id: program?.id,
    name: '',
    type: 'global_multiplier',
    multiplier: '2.0',
    bonus_points: '0',
    starts_at: '',
    ends_at: ''
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/loyalty/rules', {
      onSuccess: () => reset('name', 'multiplier', 'bonus_points', 'starts_at', 'ends_at')
    });
  };

  const deleteRule = (id: string) => {
    if (confirm('¿Estás seguro de eliminar esta regla?')) {
      router.delete(`/loyalty/rules/${id}`);
    }
  };

  if (!program) {
    return (
      <Layout>
        <div className="text-center py-12">
          <AlertCircle className="w-12 h-12 text-red-500 mx-auto mb-4" />
          <h2 className="text-xl font-bold">Programa no configurado</h2>
          <p className="text-gray-500">Primero ve a Configuración para inicializar el programa.</p>
        </div>
      </Layout>
    );
  }

  return (
    <Layout>
      <Head title="Reglas de Puntos" />

      <div className="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div className="mb-8">
          <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
            <Gift className="w-6 h-6 text-gray-500" />
            Reglas Especiales de Puntos
          </h1>
          <p className="mt-1 text-sm text-gray-500">
            Crea campañas temporales para dar más puntos a tus clientes.
          </p>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
          {/* New Rule Form */}
          <div className="lg:col-span-1">
            <motion.div 
              initial={{ opacity: 0, x: -20 }}
              animate={{ opacity: 1, x: 0 }}
              className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 sticky top-24"
            >
              <h2 className="text-lg font-bold text-gray-900 mb-4">Nueva Regla</h2>
              <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700">Nombre de Campaña</label>
                  <input
                    type="text"
                    required
                    placeholder="Ej: Black Friday 2x"
                    value={data.name}
                    onChange={e => setData('name', e.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700">Tipo de Regla</label>
                  <select
                    value={data.type}
                    onChange={e => setData('type', e.target.value)}
                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                  >
                    <option value="global_multiplier">Multiplicador Global (ej. 2x)</option>
                    <option value="bonus_flat">Puntos Extra Fijos (ej. +50 pts)</option>
                  </select>
                </div>

                {data.type === 'global_multiplier' ? (
                  <div>
                    <label className="block text-sm font-medium text-gray-700">Multiplicador</label>
                    <div className="mt-1 flex rounded-md shadow-sm">
                      <input
                        type="number"
                        step="0.1"
                        required
                        value={data.multiplier}
                        onChange={e => setData('multiplier', e.target.value)}
                        className="block w-full rounded-none rounded-l-md border-gray-300 focus:border-primary focus:ring-primary sm:text-sm"
                      />
                      <span className="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-50 px-3 text-gray-500 sm:text-sm">x</span>
                    </div>
                  </div>
                ) : (
                  <div>
                    <label className="block text-sm font-medium text-gray-700">Puntos Extra</label>
                    <div className="mt-1 flex rounded-md shadow-sm">
                      <span className="inline-flex items-center rounded-l-md border border-r-0 border-gray-300 bg-gray-50 px-3 text-gray-500 sm:text-sm">+</span>
                      <input
                        type="number"
                        required
                        value={data.bonus_points}
                        onChange={e => setData('bonus_points', e.target.value)}
                        className="block w-full rounded-none rounded-r-md border-gray-300 focus:border-primary focus:ring-primary sm:text-sm"
                      />
                    </div>
                  </div>
                )}

                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700">Inicia</label>
                    <input
                      type="date"
                      value={data.starts_at}
                      onChange={e => setData('starts_at', e.target.value)}
                      className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700">Termina</label>
                    <input
                      type="date"
                      value={data.ends_at}
                      onChange={e => setData('ends_at', e.target.value)}
                      className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary sm:text-sm"
                    />
                  </div>
                </div>

                <button
                  type="submit"
                  disabled={processing}
                  className="w-full flex justify-center items-center gap-2 rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover disabled:opacity-50 mt-4"
                >
                  <Plus className="w-4 h-4" />
                  Crear Regla
                </button>
              </form>
            </motion.div>
          </div>

          {/* Active Rules List */}
          <div className="lg:col-span-2">
            <motion.div 
              initial={{ opacity: 0, x: 20 }}
              animate={{ opacity: 1, x: 0 }}
              className="space-y-4"
            >
              {rules.length === 0 ? (
                <div className="text-center py-12 bg-white rounded-2xl border border-dashed border-gray-300">
                  <Gift className="w-12 h-12 text-gray-300 mx-auto mb-3" />
                  <p className="text-gray-500 font-medium">No hay reglas activas.</p>
                </div>
              ) : (
                rules.map((rule) => (
                  <div key={rule.id} className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center justify-between group">
                    <div className="flex items-center gap-4">
                      <div className={`w-12 h-12 rounded-xl flex items-center justify-center ${rule.type === 'global_multiplier' ? 'bg-purple-50 text-purple-600' : 'bg-emerald-50 text-emerald-600'}`}>
                        {rule.type === 'global_multiplier' ? <Percent size={24} /> : <Plus size={24} />}
                      </div>
                      <div>
                        <h3 className="font-bold text-gray-900">{rule.name}</h3>
                        <div className="flex gap-4 mt-1 text-sm text-gray-500">
                          <span className="font-medium">
                            {rule.type === 'global_multiplier' ? `${parseFloat(rule.multiplier)}x Puntos` : `+${parseFloat(rule.bonus_points)} pts extra`}
                          </span>
                          {(rule.starts_at || rule.ends_at) && (
                            <span className="flex items-center gap-1">
                              <Calendar className="w-4 h-4" />
                              {rule.starts_at ? new Date(rule.starts_at).toLocaleDateString() : 'Siempre'} - 
                              {rule.ends_at ? new Date(rule.ends_at).toLocaleDateString() : 'Siempre'}
                            </span>
                          )}
                        </div>
                      </div>
                    </div>
                    
                    <button
                      onClick={() => deleteRule(rule.id)}
                      className="p-2 text-gray-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors opacity-0 group-hover:opacity-100"
                    >
                      <Trash2 className="w-5 h-5" />
                    </button>
                  </div>
                ))
              )}
            </motion.div>
          </div>
        </div>
      </div>
    </Layout>
  );
}
