import React, { useState } from 'react';
import { Layout } from '../../Shared/Layout';
import { Shield, Users as UsersIcon, Plus, X, Search, CheckCircle2, KeyRound } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';
import { useForm, usePage } from '@inertiajs/react';

interface Role {
  id: string;
  name: string;
}

interface User {
  id: string;
  first_name: string;
  last_name: string;
  email: string;
  role_name: string;
  status: string;
}

export default function Users() {
  const { users, roles } = usePage().props as unknown as { users: User[], roles: Role[] };
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [searchTerm, setSearchTerm] = useState('');
  const [passwordUser, setPasswordUser] = useState<User | null>(null);

  const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
    first_name: '',
    last_name: '',
    email: '',
    password: '',
    role_id: '',
    job_title: ''
  });

  const passwordForm = useForm({
    password: '',
    password_confirmation: '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/settings/users', {
      onSuccess: () => {
        setIsModalOpen(false);
        reset();
        clearErrors();
      }
    });
  };

  const handlePasswordSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!passwordUser) return;

    passwordForm.put(`/settings/users/${passwordUser.id}/password`, {
      onSuccess: () => {
        setPasswordUser(null);
        passwordForm.reset();
        passwordForm.clearErrors();
      },
    });
  };

  const filteredUsers = users?.filter(u => 
    u.first_name.toLowerCase().includes(searchTerm.toLowerCase()) || 
    u.last_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
    u.email.toLowerCase().includes(searchTerm.toLowerCase())
  ) || [];

  return (
    <Layout>
      <div className="p-6 md:p-8 max-w-7xl mx-auto">
        <div className="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
          <div>
            <h1 className="text-3xl font-bold text-gray-900 flex items-center gap-3">
              <UsersIcon className="text-indigo-500" size={32} />
              Usuarios y Roles
            </h1>
            <p className="text-gray-500 mt-2">
              Gestiona el acceso de tu personal al sistema y sus permisos.
            </p>
          </div>
          
          <button 
            onClick={() => setIsModalOpen(true)}
            className="flex items-center justify-center gap-2 bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-medium hover:bg-indigo-700 transition-all shadow-sm hover:shadow"
          >
            <Plus size={20} />
            Nuevo Usuario
          </button>
        </div>

        {/* Search Bar */}
        <div className="mb-6 relative">
          <Search className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
          <input
            type="text"
            placeholder="Buscar usuarios por nombre, apellido o correo..."
            className="w-full pl-11 pr-4 py-3 bg-white/80 backdrop-blur-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all shadow-sm"
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
          />
        </div>

        {/* Users Table */}
        <div className="bg-white/80 backdrop-blur-xl rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          {filteredUsers.length > 0 ? (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="bg-gray-50/50 text-gray-500 font-medium">
                  <tr>
                    <th className="px-6 py-4">Usuario</th>
                    <th className="px-6 py-4">Email</th>
                    <th className="px-6 py-4">Rol</th>
                    <th className="px-6 py-4">Estado</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100/50">
                  {filteredUsers.map((user) => (
                    <motion.tr 
                      key={user.id} 
                      initial={{ opacity: 0 }}
                      animate={{ opacity: 1 }}
                      className="hover:bg-gray-50/30 transition-colors"
                    >
                      <td className="px-6 py-4">
                        <div className="flex items-center gap-3">
                          <div className="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold shadow-sm">
                            {user.first_name.charAt(0)}{user.last_name.charAt(0)}
                          </div>
                          <div>
                            <p className="font-semibold text-gray-900">{user.first_name} {user.last_name}</p>
                            <button
                              type="button"
                              onClick={() => setPasswordUser(user)}
                              className="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 transition-colors hover:text-indigo-900"
                            >
                              <KeyRound size={14} />
                              Cambiar contraseña
                            </button>
                          </div>
                        </div>
                      </td>
                      <td className="px-6 py-4 text-gray-600">{user.email}</td>
                      <td className="px-6 py-4">
                        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-100">
                          <Shield size={14} />
                          {user.role_name}
                        </span>
                      </td>
                      <td className="px-6 py-4">
                        <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">
                          <CheckCircle2 size={14} />
                          Activo
                        </span>
                      </td>
                    </motion.tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <div className="p-16 flex flex-col items-center justify-center text-center">
              <div className="w-24 h-24 bg-indigo-50 rounded-full flex items-center justify-center text-indigo-500 mb-6 shadow-inner">
                <UsersIcon size={48} strokeWidth={1.5} />
              </div>
              <h3 className="text-xl font-semibold text-gray-900 mb-2">No se encontraron usuarios</h3>
              <p className="text-gray-500 max-w-md">
                Intenta ajustar tu búsqueda o crea un nuevo usuario.
              </p>
            </div>
          )}
        </div>
      </div>

      {/* Create User Modal */}
      <AnimatePresence>
        {isModalOpen && (
          <>
            <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
              <motion.div
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                className="fixed inset-0 bg-gray-900/40 backdrop-blur-sm -z-10"
                onClick={() => setIsModalOpen(false)}
              />
              <motion.div
                initial={{ opacity: 0, scale: 0.95, y: 20 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.95, y: 20 }}
                className="w-full max-w-md max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl overflow-hidden relative z-10"
              >
                <div className="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50 shrink-0">
                  <h2 className="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <Plus size={20} className="text-indigo-600" />
                    Agregar Nuevo Usuario
                  </h2>
                  <button 
                    type="button"
                    onClick={() => setIsModalOpen(false)}
                    className="text-gray-400 hover:text-gray-600 transition-colors bg-white rounded-full p-1 shadow-sm border border-gray-100"
                  >
                    <X size={20} />
                  </button>
                </div>
                
                <form onSubmit={handleSubmit} className="p-6 overflow-y-auto flex-1">
                <div className="grid grid-cols-2 gap-4 mb-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Nombre</label>
                    <input
                      type="text"
                      className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all"
                      placeholder="Ej. Juan"
                      value={data.first_name}
                      onChange={e => setData('first_name', e.target.value)}
                    />
                    {errors.first_name && <p className="text-red-500 text-xs mt-1">{errors.first_name}</p>}
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Apellido</label>
                    <input
                      type="text"
                      className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all"
                      placeholder="Ej. Pérez"
                      value={data.last_name}
                      onChange={e => setData('last_name', e.target.value)}
                    />
                    {errors.last_name && <p className="text-red-500 text-xs mt-1">{errors.last_name}</p>}
                  </div>
                </div>

                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1.5">Correo Electrónico (Login)</label>
                  <input
                    type="email"
                    className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all"
                    placeholder="juan@ejemplo.com"
                    value={data.email}
                    onChange={e => setData('email', e.target.value)}
                  />
                  {errors.email && <p className="text-red-500 text-xs mt-1">{errors.email}</p>}
                </div>

                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1.5">Contraseña (Mínimo 6)</label>
                  <input
                    type="password"
                    className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all"
                    placeholder="••••••••"
                    value={data.password}
                    onChange={e => setData('password', e.target.value)}
                  />
                  {errors.password && <p className="text-red-500 text-xs mt-1">{errors.password}</p>}
                </div>

                <div className="grid grid-cols-2 gap-4 mb-6">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Rol de Sistema</label>
                    <select
                      className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all bg-white"
                      value={data.role_id}
                      onChange={e => setData('role_id', e.target.value)}
                    >
                      <option value="">Selecciona...</option>
                      {(roles || []).map(role => (
                        <option key={role.id} value={role.id}>{role.name}</option>
                      ))}
                    </select>
                    {errors.role_id && <p className="text-red-500 text-xs mt-1">{errors.role_id}</p>}
                  </div>

                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Cargo (Ej. Pastelera)</label>
                    <input
                      type="text"
                      className="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all bg-white"
                      placeholder="Cajera..."
                      value={data.job_title}
                      onChange={e => setData('job_title', e.target.value)}
                    />
                    {errors.job_title && <p className="text-red-500 text-xs mt-1">{errors.job_title}</p>}
                  </div>
                </div>

                <div className="flex justify-end gap-3 pt-4 border-t border-gray-100">
                  <button
                    type="button"
                    onClick={() => setIsModalOpen(false)}
                    className="px-5 py-2.5 rounded-xl font-medium text-gray-600 hover:bg-gray-100 transition-colors"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={processing}
                    className="px-5 py-2.5 rounded-xl font-medium text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 transition-colors flex items-center gap-2"
                  >
                    {processing ? 'Guardando...' : 'Crear Usuario'}
                  </button>
                </div>
              </form>
              </motion.div>
            </div>
          </>
        )}
      </AnimatePresence>

      {/* Change password modal */}
      <AnimatePresence>
        {passwordUser && (
          <>
            <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
              <motion.div
                initial={{ opacity: 0 }}
                animate={{ opacity: 1 }}
                exit={{ opacity: 0 }}
                className="fixed inset-0 -z-10 bg-gray-900/40 backdrop-blur-sm"
                onClick={() => setPasswordUser(null)}
              />
              <motion.form
                initial={{ opacity: 0, scale: 0.95, y: 20 }}
                animate={{ opacity: 1, scale: 1, y: 0 }}
                exit={{ opacity: 0, scale: 0.95, y: 20 }}
                onSubmit={handlePasswordSubmit}
                className="relative z-10 w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
              >
                <div className="flex items-center justify-between border-b border-gray-100 bg-gray-50/50 px-6 py-4">
                  <div>
                    <h2 className="flex items-center gap-2 text-xl font-bold text-gray-900">
                      <KeyRound size={20} className="text-indigo-600" />
                      Cambiar contraseña
                    </h2>
                    <p className="mt-1 text-sm text-gray-500">{passwordUser.first_name} {passwordUser.last_name}</p>
                  </div>
                  <button type="button" onClick={() => setPasswordUser(null)} className="rounded-full border border-gray-100 bg-white p-1 text-gray-400 shadow-sm transition-colors hover:text-gray-600">
                    <X size={20} />
                  </button>
                </div>

                <div className="space-y-4 p-6">
                  <div>
                    <label className="mb-1.5 block text-sm font-medium text-gray-700">Nueva contraseña</label>
                    <input
                      required
                      minLength={8}
                      type="password"
                      autoComplete="new-password"
                      value={passwordForm.data.password}
                      onChange={(event) => passwordForm.setData('password', event.target.value)}
                      className="w-full rounded-xl border border-gray-200 px-4 py-2 outline-none transition-all focus:border-transparent focus:ring-2 focus:ring-indigo-500"
                      placeholder="Mínimo 8 caracteres"
                    />
                    {passwordForm.errors.password && <p className="mt-1 text-xs text-red-500">{passwordForm.errors.password}</p>}
                  </div>
                  <div>
                    <label className="mb-1.5 block text-sm font-medium text-gray-700">Confirmar contraseña</label>
                    <input
                      required
                      minLength={8}
                      type="password"
                      autoComplete="new-password"
                      value={passwordForm.data.password_confirmation}
                      onChange={(event) => passwordForm.setData('password_confirmation', event.target.value)}
                      className="w-full rounded-xl border border-gray-200 px-4 py-2 outline-none transition-all focus:border-transparent focus:ring-2 focus:ring-indigo-500"
                      placeholder="Repite la contraseña"
                    />
                  </div>
                </div>

                <div className="flex justify-end gap-3 border-t border-gray-100 px-6 py-4">
                  <button type="button" onClick={() => setPasswordUser(null)} className="rounded-xl px-5 py-2.5 font-medium text-gray-600 transition-colors hover:bg-gray-100">Cancelar</button>
                  <button type="submit" disabled={passwordForm.processing} className="rounded-xl bg-indigo-600 px-5 py-2.5 font-medium text-white transition-colors hover:bg-indigo-700 disabled:opacity-50">
                    {passwordForm.processing ? 'Actualizando...' : 'Guardar contraseña'}
                  </button>
                </div>
              </motion.form>
            </div>
          </>
        )}
      </AnimatePresence>
    </Layout>
  );
}
