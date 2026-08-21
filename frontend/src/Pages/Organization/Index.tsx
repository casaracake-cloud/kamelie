import { useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Building2, MapPin, Package, Store, Factory, Calculator, Pencil, X, Check, AlertCircle } from 'lucide-react';
import { Layout } from '../../Shared/Layout';

interface Company {
  id: string;
  name: string;
  tax_identifier?: string;
  status?: string;
}

interface Branch {
  id: string;
  name: string;
  warehouses: { id: string; name: string }[];
  production_centers: { id: string; name: string }[];
  points_of_sale: { id: string; name: string }[];
}

interface Props {
  company?: Company;
  branches?: Branch[];
  flash?: { success?: string };
  [key: string]: unknown;
}

export default function OrganizationIndex() {
  const { company, branches = [], flash } = usePage<Props>().props;
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);

  const { data, setData, post, processing, errors, reset } = useForm({
    name: company?.name ?? '',
    tax_identifier: company?.tax_identifier ?? '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/organization/update', {
      onSuccess: () => setIsEditModalOpen(false),
    });
  };

  const breadcrumbs = [{ label: 'Estructura Organizacional' }];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <div className="min-h-screen bg-gray-50 p-8">
        <Head title="Estructura Organizacional" />

        <div className="max-w-7xl mx-auto">
          {/* Header */}
          <div className="flex items-center gap-3 mb-8">
            <div className="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
              <Building2 size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Estructura Organizacional</h1>
              <p className="text-gray-500">Gestiona las empresas, sucursales y puntos de operación.</p>
            </div>
          </div>

          {/* Flash success */}
          {flash?.success && (
            <div className="mb-6 flex items-center gap-2 bg-green-50 text-green-700 border border-green-200 rounded-xl px-4 py-3">
              <Check size={16} /> {flash.success}
            </div>
          )}

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {/* Main Company Card */}
            <div className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 col-span-1 lg:col-span-3">
              <div className="flex items-start justify-between">
                <div className="flex items-center gap-4">
                  <div className="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100">
                    <Building2 size={24} />
                  </div>
                  <div>
                    <h2 className="text-lg font-bold text-gray-900">
                      {company?.name ?? 'Sin empresa configurada'}
                    </h2>
                    {company?.tax_identifier && (
                      <p className="text-sm text-gray-500">RUC/NIT: {company.tax_identifier}</p>
                    )}
                    <p className="text-xs text-gray-400">ID: {company?.id ?? '—'}</p>
                  </div>
                </div>
                <button
                  onClick={() => {
                    setData({ name: company?.name ?? '', tax_identifier: company?.tax_identifier ?? '' });
                    setIsEditModalOpen(true);
                  }}
                  className="flex items-center gap-2 px-4 py-2 bg-indigo-50 text-indigo-700 text-sm font-medium rounded-lg hover:bg-indigo-100 transition-colors"
                >
                  <Pencil size={14} /> Editar
                </button>
              </div>
            </div>

            {/* Branches */}
            {branches.length === 0 ? (
              <div className="lg:col-span-3 text-center py-12 text-gray-400">
                <Building2 size={48} className="mx-auto mb-3 opacity-30" />
                <p>No hay sucursales registradas todavía.</p>
              </div>
            ) : (
              <div className="lg:col-span-3 space-y-6 pl-8 border-l-2 border-gray-200 ml-6">
                {branches.map((branch) => (
                  <div key={branch.id} className="relative">
                    <div className="absolute -left-[35px] top-6 w-8 h-0.5 bg-gray-200"></div>
                    <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                      <div className="flex items-center gap-3 mb-4">
                        <div className="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                          <MapPin size={20} />
                        </div>
                        <div>
                          <h3 className="font-bold text-gray-800">{branch.name}</h3>
                          <p className="text-xs text-gray-500">Sucursal (Branch)</p>
                        </div>
                      </div>

                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                        {/* Warehouses */}
                        {branch.warehouses.map((w) => (
                          <div key={w.id} className="bg-gray-50 p-4 rounded-lg border border-gray-100 flex items-center gap-3">
                            <div className="w-8 h-8 rounded-md bg-amber-100 text-amber-700 flex items-center justify-center">
                              <Package size={16} />
                            </div>
                            <div>
                              <p className="text-sm font-medium text-gray-900">{w.name}</p>
                              <p className="text-xs text-gray-500">Depósito / Almacén</p>
                            </div>
                          </div>
                        ))}

                        {/* Production Centers */}
                        {branch.production_centers.map((pc) => (
                          <div key={pc.id} className="bg-gray-50 p-4 rounded-lg border border-gray-100 flex items-center gap-3">
                            <div className="w-8 h-8 rounded-md bg-rose-100 text-rose-700 flex items-center justify-center">
                              <Factory size={16} />
                            </div>
                            <div>
                              <p className="text-sm font-medium text-gray-900">{pc.name}</p>
                              <p className="text-xs text-gray-500">Centro de Producción</p>
                            </div>
                          </div>
                        ))}

                        {/* Points of Sale */}
                        {branch.points_of_sale.map((pos) => (
                          <div key={pos.id} className="bg-gray-50 p-4 rounded-lg border border-gray-100 flex items-center gap-3">
                            <div className="w-8 h-8 rounded-md bg-purple-100 text-purple-700 flex items-center justify-center">
                              <Store size={16} />
                            </div>
                            <div>
                              <p className="text-sm font-medium text-gray-900">{pos.name}</p>
                              <p className="text-xs text-gray-500">Caja / Punto de Venta</p>
                            </div>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        {/* Edit Modal */}
        {isEditModalOpen && (
          <div className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
            <div className="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
              <div className="flex items-center justify-between mb-6">
                <h3 className="text-lg font-bold text-gray-900">Editar Empresa</h3>
                <button onClick={() => { setIsEditModalOpen(false); reset(); }} className="text-gray-400 hover:text-gray-600">
                  <X size={20} />
                </button>
              </div>

              <form onSubmit={handleSubmit} className="space-y-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Nombre de la Empresa *</label>
                  <input
                    type="text"
                    value={data.name}
                    onChange={e => setData('name', e.target.value)}
                    className="w-full border border-gray-200 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 outline-none"
                    placeholder="Ej. Mi Empresa S.A."
                  />
                  {errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">RUC / NIT / Tax ID</label>
                  <input
                    type="text"
                    value={data.tax_identifier}
                    onChange={e => setData('tax_identifier', e.target.value)}
                    className="w-full border border-gray-200 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-indigo-200 outline-none"
                    placeholder="Ej. 20123456789"
                  />
                </div>

                <div className="flex items-center gap-2 bg-blue-50 text-blue-700 text-xs px-3 py-2 rounded-lg">
                  <AlertCircle size={14} className="shrink-0" /> Para agregar sucursales o cajas nuevas, contacta al administrador del sistema.
                </div>

                <div className="flex gap-3 pt-2">
                  <button
                    type="button"
                    onClick={() => { setIsEditModalOpen(false); reset(); }}
                    className="flex-1 px-4 py-2.5 border border-gray-200 text-gray-600 rounded-lg hover:bg-gray-50 transition-colors"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={processing}
                    className="flex-1 px-4 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors font-medium"
                  >
                    {processing ? 'Guardando...' : 'Guardar cambios'}
                  </button>
                </div>
              </form>
            </div>
          </div>
        )}
      </div>
    </Layout>
  );
}
