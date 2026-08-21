import { Head, useForm } from '@inertiajs/react';
import { Layout } from '../../Shared/Layout';
import { Save, Award, TrendingUp, Settings as SettingsIcon } from 'lucide-react';
import { motion } from 'framer-motion';
import { useState } from 'react';

interface Tier {
  name: string;
  min_points: number;
  multiplier: number;
}

interface Props {
  program: {
    id: string;
    default_points_per_dollar: number;
    redemption_rate: number;
    is_active: boolean;
    tiers: Tier[];
  };
}

export default function LoyaltySettings({ program }: Props) {
  const { data, setData, post, processing } = useForm({
    default_points_per_dollar: program.default_points_per_dollar,
    redemption_rate: program.redemption_rate,
    is_active: program.is_active,
    tiers: program.tiers,
  });

  const [saved, setSaved] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/loyalty/settings', {
      preserveScroll: true,
      onSuccess: () => {
        setSaved(true);
        setTimeout(() => setSaved(false), 3000);
      }
    });
  };

  const handleTierChange = (index: number, field: keyof Tier, value: string | number) => {
    const newTiers = [...data.tiers];
    newTiers[index] = { ...newTiers[index], [field]: Number(value) || value };
    setData('tiers', newTiers);
  };

  return (
    <Layout>
      <Head title="Configuración de Fidelización" />

      <div className="max-w-4xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div className="mb-8">
          <h1 className="text-2xl font-bold text-gray-900 flex items-center gap-2">
            <SettingsIcon className="w-6 h-6 text-gray-500" />
            Configuración de Recompensas
          </h1>
          <p className="mt-1 text-sm text-gray-500">
            Define las reglas generales y los niveles para tus clientes.
          </p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-8">
          {/* General Settings */}
          <motion.div 
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            className="bg-white shadow-sm ring-1 ring-gray-900/5 sm:rounded-2xl overflow-hidden"
          >
            <div className="px-4 py-6 sm:p-8">
              <div className="grid max-w-2xl grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-6">
                <div className="sm:col-span-3">
                  <label className="block text-sm font-medium leading-6 text-gray-900">
                    Puntos por Dólar
                  </label>
                  <div className="mt-2 flex rounded-md shadow-sm ring-1 ring-inset ring-gray-300 focus-within:ring-2 focus-within:ring-inset focus-within:ring-primary sm:max-w-md">
                    <span className="flex select-none items-center pl-3 text-gray-500 sm:text-sm">Bs. 1 =</span>
                    <input
                      type="number"
                      step="0.01"
                      value={data.default_points_per_dollar}
                      onChange={e => setData('default_points_per_dollar', parseFloat(e.target.value))}
                      className="block flex-1 border-0 bg-transparent py-1.5 pl-1 text-gray-900 placeholder:text-gray-400 focus:ring-0 sm:text-sm sm:leading-6"
                    />
                    <span className="flex select-none items-center pr-3 text-gray-500 sm:text-sm">pts</span>
                  </div>
                </div>

                <div className="sm:col-span-3">
                  <label className="block text-sm font-medium leading-6 text-gray-900">
                    Valor del Punto (Canje)
                  </label>
                  <div className="mt-2 flex rounded-md shadow-sm ring-1 ring-inset ring-gray-300 focus-within:ring-2 focus-within:ring-inset focus-within:ring-primary sm:max-w-md">
                    <span className="flex select-none items-center pl-3 text-gray-500 sm:text-sm">1 pt = $</span>
                    <input
                      type="number"
                      step="0.001"
                      value={data.redemption_rate}
                      onChange={e => setData('redemption_rate', parseFloat(e.target.value))}
                      className="block flex-1 border-0 bg-transparent py-1.5 pl-1 text-gray-900 placeholder:text-gray-400 focus:ring-0 sm:text-sm sm:leading-6"
                    />
                  </div>
                  <p className="mt-2 text-xs text-gray-500">Ejemplo: 0.01 significa que 100 puntos = Bs. 1</p>
                </div>

                <div className="sm:col-span-6 flex items-center gap-3">
                  <input
                    type="checkbox"
                    checked={data.is_active}
                    onChange={e => setData('is_active', e.target.checked)}
                    className="h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary"
                  />
                  <label className="text-sm font-medium leading-6 text-gray-900">
                    Programa Activo (Permite acumular y canjear)
                  </label>
                </div>
              </div>
            </div>
          </motion.div>

          {/* Tiers Settings */}
          <motion.div 
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.1 }}
            className="bg-white shadow-sm ring-1 ring-gray-900/5 sm:rounded-2xl overflow-hidden"
          >
            <div className="px-4 py-6 sm:p-8">
              <div className="flex items-center gap-2 mb-6">
                <TrendingUp className="w-5 h-5 text-gray-500" />
                <h2 className="text-base font-semibold leading-7 text-gray-900">Niveles de Cliente</h2>
              </div>
              
              <div className="space-y-6">
                {data.tiers.map((tier, index) => (
                  <div key={index} className="grid grid-cols-1 gap-4 sm:grid-cols-4 items-end p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <div>
                      <label className="block text-xs font-medium text-gray-500">Nivel</label>
                      <input
                        type="text"
                        value={tier.name}
                        onChange={e => handleTierChange(index, 'name', e.target.value)}
                        className="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-primary sm:text-sm"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-medium text-gray-500">Puntos Mínimos</label>
                      <input
                        type="number"
                        value={tier.min_points}
                        onChange={e => handleTierChange(index, 'min_points', e.target.value)}
                        className="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-primary sm:text-sm"
                      />
                    </div>
                    <div>
                      <label className="block text-xs font-medium text-gray-500">Multiplicador (Ej. 1.2x)</label>
                      <input
                        type="number"
                        step="0.1"
                        value={tier.multiplier}
                        onChange={e => handleTierChange(index, 'multiplier', e.target.value)}
                        className="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-primary sm:text-sm"
                      />
                    </div>
                    <div className="flex justify-center pb-2">
                      <Award className={`w-6 h-6 ${
                        index === 0 ? 'text-amber-700' :
                        index === 1 ? 'text-gray-400' :
                        index === 2 ? 'text-yellow-400' : 'text-purple-500'
                      }`} />
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </motion.div>

          <div className="flex items-center justify-end gap-x-6">
            {saved && <span className="text-sm text-green-600 font-medium">¡Guardado con éxito!</span>}
            <button
              type="submit"
              disabled={processing}
              className="inline-flex justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:opacity-50"
            >
              <Save className="w-4 h-4 mr-2" />
              {processing ? 'Guardando...' : 'Guardar Configuración'}
            </button>
          </div>
        </form>
      </div>
    </Layout>
  );
}
