import { Layout } from '@/Shared/Layout';
import { useState, useRef, useCallback, useEffect } from 'react';
import { Head, Link, useForm, router } from '@inertiajs/react';
import { motion, AnimatePresence } from 'framer-motion';
import type { Variants } from 'framer-motion';
import { 
  Users, Search, Plus, Filter, MoreVertical, Building2, 
  Mail, Phone, MapPin, CreditCard, Clock, ArrowRight, X, ChevronLeft, ChevronRight, Trash2, Edit,
  Sparkles, User, MoreHorizontal, Eye, Pencil, ToggleLeft
} from 'lucide-react';

interface Customer {
  id: string;
  code: string;
  name: string;
  tax_id: string;
  email: string | null;
  phone: string | null;
  address: string | null;
  type: 'Individual' | 'Company';
  status: 'Active' | 'Inactive' | 'Suspended';
  created_at: string;
  loyalty_account?: {
    id: string;
    points_balance: string | number;
    tier: string;
    transactions?: Array<{
      id: string;
      type: string;
      points: string | number;
      balance_after: string | number;
      description: string | null;
      created_at: string;
    }>;
  } | null;
}

interface PaginationData {
  data: Customer[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  links: { url: string | null; label: string; active: boolean }[];
}

interface Props {
  customers: PaginationData;
  filters: {
    search: string;
    status: string;
    type: string;
  };
  openCreate?: boolean;
}

const statusStyles: Record<string, string> = {
  Active: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  Inactive: 'bg-gray-100 text-gray-500 border-gray-200',
  Suspended: 'bg-rose-50 text-rose-600 border-rose-200',
};
const statusLabels: Record<string, string> = {
  Active: 'Activo',
  Inactive: 'Inactivo',
  Suspended: 'Suspendido',
};

export default function CustomersIndex({ customers, filters, openCreate = false }: Props) {
  const [showCreateModal, setShowCreateModal] = useState(openCreate);
  const [searchValue, setSearchValue] = useState(filters.search || '');
  const [openMenuId, setOpenMenuId] = useState<string | null>(null);
  const [deleteConfirmId, setDeleteConfirmId] = useState<string | null>(null);
  const [editingCustomer, setEditingCustomer] = useState<Customer | null>(null);
  const [selectedCustomer, setSelectedCustomer] = useState<Customer | null>(null);
  const [redeemPoints, setRedeemPoints] = useState('');
  const [redeemDescription, setRedeemDescription] = useState('');
  const [redeeming, setRedeeming] = useState(false);
  const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);

  const form = useForm({
    name: '',
    tax_id: '',
    email: '',
    phone: '',
    address: '',
    type: 'Individual' as 'Individual' | 'Company',
  });

  useEffect(() => {
    if (openCreate) setShowCreateModal(true);
  }, [openCreate]);

  // Debounced search
  const handleSearch = useCallback((value: string) => {
    setSearchValue(value);
    if (searchTimeout.current) clearTimeout(searchTimeout.current);
    searchTimeout.current = setTimeout(() => {
      router.get('/customers', { search: value, status: filters.status, type: filters.type }, { preserveState: true, replace: true });
    }, 400);
  }, [filters.status, filters.type]);

  const handleFilterStatus = (status: string) => {
    router.get('/customers', { search: searchValue, status: status === filters.status ? '' : status, type: filters.type }, { preserveState: true, replace: true });
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const options = {
      onSuccess: () => {
        form.reset();
        setShowCreateModal(false);
        setEditingCustomer(null);
      },
    };

    if (editingCustomer) {
      form.put(`/customers/${editingCustomer.id}`, options);
      return;
    }

    form.post('/customers', options);
  };

  const handleEdit = (customer: Customer) => {
    setOpenMenuId(null);
    setEditingCustomer(customer);
    form.setData({
      name: customer.name,
      tax_id: customer.tax_id || '',
      email: customer.email || '',
      phone: customer.phone || '',
      address: customer.address || '',
      type: customer.type,
    });
    setShowCreateModal(true);
  };

  const closeCustomerForm = () => {
    setShowCreateModal(false);
    setEditingCustomer(null);
    form.reset();
  };

  const handleRedeemPoints = (event: React.FormEvent) => {
    event.preventDefault();
    if (!selectedCustomer?.loyalty_account || !redeemPoints || !redeemDescription) return;

    setRedeeming(true);
    router.post(`/loyalty/accounts/${selectedCustomer.loyalty_account.id}/redeem`, {
      points: redeemPoints,
      description: redeemDescription,
    }, {
      preserveScroll: true,
      onSuccess: () => {
        setRedeemPoints('');
        setRedeemDescription('');
        setSelectedCustomer(null);
      },
      onFinish: () => setRedeeming(false),
    });
  };

  const handleDelete = (id: string) => {
    router.delete(`/customers/${id}`, {
      onSuccess: () => setDeleteConfirmId(null),
    });
  };

  const handleToggleStatus = (id: string) => {
    router.patch(`/customers/${id}/toggle-status`, {}, {
      onSuccess: () => setOpenMenuId(null),
    });
  };

  const itemVariants: Variants = {
    hidden: { opacity: 0, y: 8 },
    show: { opacity: 1, y: 0, transition: { type: 'spring', stiffness: 300, damping: 24 } },
  };
  const containerVariants: Variants = {
    hidden: { opacity: 0 },
    show: { opacity: 1, transition: { staggerChildren: 0.03 } },
  };

  const breadcrumbs = [
    { label: 'Personas', url: '/personas' },
    { label: 'Directorio de Clientes' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <Head title="Directorio de Clientes" />
      <Head title="Directorio de Clientes" />

        {/* Header - We can keep a localized header or just use the Layout's header. 
            Since Layout has its own header, we will just use a localized sub-header. */}
        <div className="p-8 pb-4 flex items-center justify-between">
          <div className="flex items-center gap-4">
            <div className="w-10 h-10 rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center shadow-inner">
              <Users size={22} strokeWidth={2.5} />
            </div>
            <div>
              <h1 className="text-xl md:text-2xl font-bold text-gray-800 tracking-tight">Directorio de Clientes</h1>
              <p className="text-xs text-gray-400 font-medium">{customers.total} clientes registrados</p>
            </div>
          </div>
          <motion.button
            whileHover={{ scale: 1.03 }}
            whileTap={{ scale: 0.97 }}
            onClick={() => setShowCreateModal(true)}
            className="px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-2xl shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all flex items-center gap-2"
          >
            <Plus size={18} strokeWidth={2.5} />
            Nuevo Cliente
          </motion.button>
        </div>

        {/* Content */}
        <div className="px-8 pb-8 flex-1 overflow-auto">
          {/* Subtle glow */}
          <div className="absolute top-16 left-72 right-0 h-64 bg-gradient-to-b from-sky-50/40 to-transparent -z-10 pointer-events-none" />

          {/* Search & Filter Bar */}
          <motion.div
            initial={{ opacity: 0, y: -10 }}
            animate={{ opacity: 1, y: 0 }}
            className="bg-white/80 backdrop-blur-sm p-4 rounded-2xl shadow-sm border border-gray-100/50 mb-6 flex gap-3 items-center"
          >
            <div className="flex-1 relative">
              <Search className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
              <input
                type="text"
                value={searchValue}
                onChange={(e) => handleSearch(e.target.value)}
                placeholder="Buscar por nombre, teléfono, código o email..."
                className="w-full pl-12 pr-4 py-2.5 bg-gray-50/80 border-none rounded-xl focus:ring-2 focus:ring-sky-200 outline-none text-sm font-medium placeholder:text-gray-400"
              />
            </div>
            {['Active', 'Inactive', 'Suspended'].map((s) => (
              <button
                key={s}
                onClick={() => handleFilterStatus(s)}
                className={`px-4 py-2 text-xs font-bold rounded-xl transition-all border ${
                  filters.status === s ? statusStyles[s] + ' scale-105 shadow-sm' : 'text-gray-400 bg-gray-50 border-gray-100 hover:bg-gray-100'
                }`}
              >
                {statusLabels[s]}
              </button>
            ))}
          </motion.div>

          {/* Data Table */}
          {customers.data.length === 0 ? (
            <motion.div
              initial={{ opacity: 0, scale: 0.95 }}
              animate={{ opacity: 1, scale: 1 }}
              className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50 p-16 text-center"
            >
              <div className="w-20 h-20 rounded-full bg-sky-50 text-sky-400 flex items-center justify-center mx-auto mb-6">
                <Sparkles size={36} />
              </div>
              <h3 className="text-xl font-bold text-gray-800 mb-2">Sin clientes aún</h3>
              <p className="text-gray-400 mb-8 max-w-sm mx-auto">Registra tu primer cliente para empezar a construir tu cartera de ventas.</p>
              <motion.button
                whileHover={{ scale: 1.03 }}
                whileTap={{ scale: 0.97 }}
                onClick={() => setShowCreateModal(true)}
                className="px-6 py-3 bg-primary text-white text-sm font-semibold rounded-2xl shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all inline-flex items-center gap-2"
              >
                <Plus size={18} /> Registrar Primer Cliente
              </motion.button>
            </motion.div>
          ) : (
            <motion.div
              variants={containerVariants}
              initial="hidden"
              animate="show"
              className="bg-white/80 backdrop-blur-sm rounded-3xl shadow-sm border border-gray-100/50"
            >
              <table className="w-full text-left border-collapse">
                <thead>
                  <tr className="bg-gray-50/60 text-gray-400 text-[11px] uppercase tracking-widest border-b border-gray-100/50">
                    <th className="px-6 py-4 font-bold">Código</th>
                    <th className="px-6 py-4 font-bold">Cliente</th>
                    <th className="px-6 py-4 font-bold">Puntos</th>
                    <th className="px-6 py-4 font-bold">Contacto</th>
                    <th className="px-6 py-4 font-bold">Tipo</th>
                    <th className="px-6 py-4 font-bold">Estado</th>
                    <th className="px-6 py-4 font-bold text-right">Acciones</th>
                  </tr>
                </thead>
                <tbody className="text-sm divide-y divide-gray-50">
                  {customers.data.map((customer) => (
                    <motion.tr
                      key={customer.id}
                      variants={itemVariants}
                      className="hover:bg-sky-50/30 transition-colors group cursor-pointer"
                    >
                      <td className="px-6 py-4 font-mono text-xs text-gray-400 font-semibold">{customer.code}</td>
                      <td className="px-6 py-4">
                        <div className="flex items-center gap-3">
                          <div className="w-9 h-9 rounded-full bg-gradient-to-br from-sky-100 to-indigo-100 text-sky-600 flex items-center justify-center font-bold text-xs flex-shrink-0">
                            {customer.name.charAt(0).toUpperCase()}
                          </div>
                          <div>
                            <div className="font-bold text-gray-900 group-hover:text-primary transition-colors">{customer.name}</div>
                            {customer.tax_id && <div className="text-xs text-gray-400">{customer.tax_id}</div>}
                          </div>
                        </div>
                      </td>
                      <td className="px-6 py-4">
                        {customer.loyalty_account ? (
                          <div className="flex flex-col">
                            <span className="text-sm font-black text-amber-500">{parseFloat(String(customer.loyalty_account.points_balance)).toFixed(0)} pts</span>
                            <span className="text-[10px] font-bold uppercase text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full inline-block mt-1 w-max">{customer.loyalty_account.tier}</span>
                          </div>
                        ) : (
                          <span className="text-xs text-gray-300">—</span>
                        )}
                      </td>
                      <td className="px-6 py-4">
                        <div className="space-y-1">
                          {customer.phone && (
                            <div className="flex items-center gap-1.5 text-xs text-gray-500">
                              <Phone size={12} /> {customer.phone}
                            </div>
                          )}
                          {customer.email && (
                            <div className="flex items-center gap-1.5 text-xs text-gray-400">
                              <Mail size={12} /> {customer.email}
                            </div>
                          )}
                          {!customer.phone && !customer.email && <span className="text-xs text-gray-300">—</span>}
                        </div>
                      </td>
                      <td className="px-6 py-4">
                        <div className="flex items-center gap-1.5 text-xs text-gray-500 font-medium">
                          {customer.type === 'Company' ? <Building2 size={14} /> : <User size={14} />}
                          {customer.type === 'Company' ? 'Empresa' : 'Persona'}
                        </div>
                      </td>
                      <td className="px-6 py-4">
                        <span className={`inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border ${statusStyles[customer.status]}`}>
                          {statusLabels[customer.status]}
                        </span>
                      </td>
                      <td className="px-6 py-4 text-right">
                        <div className="relative">
                          <button
                            aria-label={`Acciones para ${customer.name}`}
                            onClick={(e) => { e.stopPropagation(); setOpenMenuId(openMenuId === customer.id ? null : customer.id); }}
                            className="w-8 h-8 rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700 flex items-center justify-center transition-all ml-auto"
                          >
                            <MoreHorizontal size={16} />
                          </button>

                          {openMenuId === customer.id && (
                            <>
                              <div className="fixed inset-0 z-30" onClick={() => setOpenMenuId(null)} />
                              <motion.div
                                initial={{ opacity: 0, scale: 0.9, y: -4 }}
                                animate={{ opacity: 1, scale: 1, y: 0 }}
                                className="absolute right-0 top-10 z-40 w-52 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 overflow-hidden"
                              >
                                <button onClick={() => { setOpenMenuId(null); setSelectedCustomer(customer); }} className="w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-sky-50 hover:text-sky-700 flex items-center gap-3 transition-colors font-medium">
                                  <Eye size={15} /> Ver Ficha
                                </button>
                                <button onClick={() => handleEdit(customer)} className="w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-amber-50 hover:text-amber-700 flex items-center gap-3 transition-colors font-medium">
                                  <Pencil size={15} /> Editar
                                </button>
                                <button
                                  onClick={() => handleToggleStatus(customer.id)}
                                  className="w-full px-4 py-2.5 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700 flex items-center gap-3 transition-colors font-medium"
                                >
                                  <ToggleLeft size={15} />
                                  {customer.status === 'Active' ? 'Desactivar' : 'Activar'}
                                </button>
                                <div className="border-t border-gray-100 my-1" />
                                <button
                                  onClick={() => { setOpenMenuId(null); setDeleteConfirmId(customer.id); }}
                                  className="w-full px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 flex items-center gap-3 transition-colors font-medium"
                                >
                                  <Trash2 size={15} /> Eliminar
                                </button>
                              </motion.div>
                            </>
                          )}
                        </div>
                      </td>
                    </motion.tr>
                  ))}
                </tbody>
              </table>

              {/* Pagination */}
              {customers.last_page > 1 && (
                <div className="px-6 py-4 border-t border-gray-100/50 flex items-center justify-between bg-gray-50/30">
                  <p className="text-xs text-gray-400 font-medium">
                    Mostrando {((customers.current_page - 1) * customers.per_page) + 1} - {Math.min(customers.current_page * customers.per_page, customers.total)} de {customers.total}
                  </p>
                  <div className="flex gap-1">
                    {customers.links.map((link, i) => {
                      if (!link.url) return null;
                      const label = link.label.replace('&laquo;', '«').replace('&raquo;', '»');
                      return (
                        <Link
                          key={i}
                          href={link.url}
                          preserveState
                          className={`px-3 py-1.5 text-xs font-bold rounded-lg transition-all ${
                            link.active ? 'bg-primary text-white shadow-sm' : 'text-gray-500 hover:bg-gray-100'
                          }`}
                          dangerouslySetInnerHTML={{ __html: label }}
                        />
                      );
                    })}
                  </div>
                </div>
              )}
            </motion.div>
          )}
        </div>

      {/* ─── CREATE MODAL (Slide-over) ─── */}
      {showCreateModal && (
        <div className="fixed inset-0 z-50 flex justify-end">
          {/* Overlay */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={closeCustomerForm}
            className="absolute inset-0 bg-black/20 backdrop-blur-sm"
          />

          {/* Panel */}
          <motion.div
            initial={{ x: '100%' }}
            animate={{ x: 0 }}
            exit={{ x: '100%' }}
            transition={{ type: 'spring', stiffness: 300, damping: 30 }}
            className="relative w-full max-w-lg bg-white/95 backdrop-blur-2xl shadow-2xl border-l border-gray-200/60 flex flex-col"
          >
            {/* Header */}
            <div className="h-16 px-8 flex items-center justify-between border-b border-gray-100 flex-shrink-0">
              <h2 className="text-lg font-bold text-gray-900 tracking-tight">{editingCustomer ? 'Editar Cliente' : 'Nuevo Cliente'}</h2>
              <button
                onClick={closeCustomerForm}
                className="w-8 h-8 rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700 flex items-center justify-center transition-all"
              >
                <X size={18} />
              </button>
            </div>

            {/* Form */}
            <form id="customer-form" onSubmit={handleSubmit} className="flex-1 overflow-auto p-8 space-y-6">
              {/* Type Selector */}
              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Tipo de Cliente</label>
                <div className="grid grid-cols-2 gap-3">
                  {([['Individual', 'Persona', User], ['Company', 'Empresa', Building2]] as const).map(([val, label, Icon]) => (
                    <button
                      key={val}
                      type="button"
                      onClick={() => form.setData('type', val)}
                      className={`p-4 rounded-2xl border-2 transition-all flex flex-col items-center gap-2 ${
                        form.data.type === val
                          ? 'border-primary bg-primary/5 text-primary shadow-sm'
                          : 'border-gray-100 text-gray-400 hover:border-gray-200 hover:bg-gray-50'
                      }`}
                    >
                      <Icon size={24} />
                      <span className="text-sm font-semibold">{label}</span>
                    </button>
                  ))}
                </div>
              </div>

              {/* Name */}
              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">
                  {form.data.type === 'Company' ? 'Razón Social' : 'Nombre Completo'} *
                </label>
                <input
                  type="text"
                  value={form.data.name}
                  onChange={(e) => form.setData('name', e.target.value)}
                  placeholder={form.data.type === 'Company' ? 'Ej: Pastelería El Buen Sabor S.A.' : 'Ej: María González'}
                  className="w-full px-4 py-3 bg-gray-50/80 border border-gray-100 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary/50 outline-none text-sm font-medium placeholder:text-gray-300 transition-all"
                  required
                />
                {form.errors.name && <p className="text-xs text-red-500 mt-1">{form.errors.name}</p>}
              </div>

              {/* Tax ID */}
              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">NIT / Documento</label>
                <input
                  type="text"
                  value={form.data.tax_id}
                  onChange={(e) => form.setData('tax_id', e.target.value)}
                  placeholder="Ej: 12345678-9"
                  className="w-full px-4 py-3 bg-gray-50/80 border border-gray-100 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary/50 outline-none text-sm font-medium placeholder:text-gray-300 transition-all"
                />
              </div>

              {/* Phone & Email row */}
              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">
                    <Phone size={12} className="inline mr-1" /> Teléfono / WhatsApp
                  </label>
                  <input
                    type="tel"
                    value={form.data.phone}
                    onChange={(e) => form.setData('phone', e.target.value)}
                    placeholder="+502 5555-1234"
                    className="w-full px-4 py-3 bg-gray-50/80 border border-gray-100 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary/50 outline-none text-sm font-medium placeholder:text-gray-300 transition-all"
                  />
                </div>
                <div>
                  <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">
                    <Mail size={12} className="inline mr-1" /> Correo electrónico
                  </label>
                  <input
                    type="email"
                    value={form.data.email}
                    onChange={(e) => form.setData('email', e.target.value)}
                    placeholder="correo@email.com"
                    className="w-full px-4 py-3 bg-gray-50/80 border border-gray-100 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary/50 outline-none text-sm font-medium placeholder:text-gray-300 transition-all"
                  />
                  {form.errors.email && <p className="text-xs text-red-500 mt-1">{form.errors.email}</p>}
                </div>
              </div>

              {/* Address */}
              <div>
                <label className="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">
                  <MapPin size={12} className="inline mr-1" /> Dirección de Entrega
                </label>
                <textarea
                  value={form.data.address}
                  onChange={(e) => form.setData('address', e.target.value)}
                  placeholder="Zona 10, Ciudad Guatemala..."
                  rows={2}
                  className="w-full px-4 py-3 bg-gray-50/80 border border-gray-100 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary/50 outline-none text-sm font-medium placeholder:text-gray-300 transition-all resize-none"
                />
              </div>
            </form>

            {/* Footer */}
            <div className="p-6 border-t border-gray-100 flex-shrink-0 flex items-center gap-3">
              <button
                type="button"
                onClick={closeCustomerForm}
                className="flex-1 px-4 py-3 text-sm font-semibold text-gray-500 bg-gray-100 rounded-2xl hover:bg-gray-200 transition-all"
              >
                Cancelar
              </button>
              <motion.button
                type="submit"
                form="customer-form"
                whileHover={{ scale: 1.02 }}
                whileTap={{ scale: 0.98 }}
                disabled={form.processing || !form.data.name}
                className="flex-1 px-4 py-3 text-sm font-bold text-white bg-primary rounded-2xl shadow-md shadow-primary/20 hover:shadow-lg hover:shadow-primary/30 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {form.processing ? 'Guardando...' : editingCustomer ? 'Guardar Cambios' : 'Crear Cliente'}
              </motion.button>
            </div>
          </motion.div>
        </div>
      )}
      {selectedCustomer && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div className="absolute inset-0 bg-black/20 backdrop-blur-sm" onClick={() => setSelectedCustomer(null)} />
          <div className="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-2xl">
            <div className="mb-5 flex items-start justify-between gap-4">
              <div>
                <p className="text-xs font-bold uppercase tracking-widest text-gray-400">Ficha de cliente</p>
                <h2 className="mt-1 text-xl font-bold text-gray-900">{selectedCustomer.name}</h2>
              </div>
              <button onClick={() => setSelectedCustomer(null)} className="rounded-xl p-2 text-gray-400 hover:bg-gray-100"><X size={18} /></button>
            </div>
            <dl className="space-y-3 text-sm">
              <div className="flex justify-between gap-4"><dt className="text-gray-500">Código</dt><dd className="font-medium text-gray-900">{selectedCustomer.code}</dd></div>
              <div className="flex justify-between gap-4"><dt className="text-gray-500">Documento</dt><dd className="font-medium text-gray-900">{selectedCustomer.tax_id || 'No registrado'}</dd></div>
              <div className="flex justify-between gap-4"><dt className="text-gray-500">Teléfono</dt><dd className="font-medium text-gray-900">{selectedCustomer.phone || 'No registrado'}</dd></div>
              <div className="flex justify-between gap-4"><dt className="text-gray-500">Correo</dt><dd className="break-all text-right font-medium text-gray-900">{selectedCustomer.email || 'No registrado'}</dd></div>
              <div className="flex justify-between gap-4"><dt className="text-gray-500">Dirección</dt><dd className="text-right font-medium text-gray-900">{selectedCustomer.address || 'No registrada'}</dd></div>
            </dl>
            {selectedCustomer.loyalty_account ? (
              <div className="mt-6 border-t border-gray-100 pt-5">
                <div className="flex items-center justify-between rounded-2xl bg-amber-50 p-4">
                  <div><p className="text-xs font-bold uppercase tracking-wider text-amber-700">Puntos disponibles</p><p className="mt-1 text-2xl font-black text-amber-800">{Number(selectedCustomer.loyalty_account.points_balance).toFixed(0)} pts</p></div>
                  <span className="rounded-full bg-white px-3 py-1 text-xs font-bold text-amber-700 shadow-sm">{selectedCustomer.loyalty_account.tier}</span>
                </div>
                <form onSubmit={handleRedeemPoints} className="mt-4 space-y-3 rounded-2xl bg-gray-50 p-4">
                  <p className="text-sm font-bold text-gray-900">Canje manual en caja</p>
                  <input type="number" min="1" step="1" max={Number(selectedCustomer.loyalty_account.points_balance)} required value={redeemPoints} onChange={event => setRedeemPoints(event.target.value)} placeholder="Puntos a canjear" className="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm" />
                  <input required value={redeemDescription} onChange={event => setRedeemDescription(event.target.value)} placeholder="Motivo o premio entregado" className="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm" />
                  <button disabled={redeeming} className="w-full rounded-xl bg-amber-500 px-3 py-2 text-sm font-bold text-white disabled:opacity-50">{redeeming ? 'Canjeando...' : 'Canjear puntos'}</button>
                </form>
                {(selectedCustomer.loyalty_account.transactions?.length || 0) > 0 && <div className="mt-4"><p className="mb-2 text-sm font-bold text-gray-900">Últimos movimientos</p><div className="space-y-2">{selectedCustomer.loyalty_account.transactions!.slice(0, 5).map(transaction => <div key={transaction.id} className="flex items-center justify-between gap-3 text-xs"><div><p className="font-medium text-gray-800">{transaction.description || transaction.type}</p><p className="text-gray-400">{new Date(transaction.created_at).toLocaleDateString()}</p></div><span className={Number(transaction.points) < 0 ? 'font-bold text-rose-600' : 'font-bold text-emerald-600'}>{Number(transaction.points) > 0 ? '+' : ''}{Number(transaction.points).toFixed(0)} pts</span></div>)}</div></div>}
              </div>
            ) : (
              <p className="mt-6 rounded-2xl bg-gray-50 p-4 text-sm text-gray-500">Este cliente todavía no tiene una cuenta de puntos. Se crea automáticamente al comprar con el programa de fidelización activo.</p>
            )}
            <button onClick={() => { setSelectedCustomer(null); handleEdit(selectedCustomer); }} className="mt-6 w-full rounded-2xl bg-primary px-4 py-3 text-sm font-bold text-white">Editar cliente</button>
          </div>
        </div>
      )}
      {/* ─── DELETE CONFIRMATION MODAL ─── */}
      {deleteConfirmId && (
        <div className="fixed inset-0 z-50 flex items-center justify-center">
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            onClick={() => setDeleteConfirmId(null)}
            className="absolute inset-0 bg-black/20 backdrop-blur-sm"
          />
          <motion.div
            initial={{ opacity: 0, scale: 0.9 }}
            animate={{ opacity: 1, scale: 1 }}
            transition={{ type: 'spring', stiffness: 300, damping: 25 }}
            className="relative bg-white rounded-3xl shadow-2xl p-8 max-w-sm w-full mx-4"
          >
            <div className="w-14 h-14 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center mx-auto mb-4">
              <Trash2 size={28} />
            </div>
            <h3 className="text-lg font-bold text-gray-900 text-center mb-2">¿Eliminar cliente?</h3>
            <p className="text-sm text-gray-500 text-center mb-6">
              El cliente será eliminado del directorio. Esta acción se puede revertir desde el sistema.
            </p>
            <div className="flex gap-3">
              <button
                onClick={() => setDeleteConfirmId(null)}
                className="flex-1 px-4 py-3 text-sm font-semibold text-gray-500 bg-gray-100 rounded-2xl hover:bg-gray-200 transition-all"
              >
                Cancelar
              </button>
              <motion.button
                whileHover={{ scale: 1.02 }}
                whileTap={{ scale: 0.98 }}
                onClick={() => handleDelete(deleteConfirmId)}
                className="flex-1 px-4 py-3 text-sm font-bold text-white bg-red-500 rounded-2xl shadow-md shadow-red-200 hover:bg-red-600 transition-all"
              >
                Sí, Eliminar
              </motion.button>
            </div>
          </motion.div>
        </div>
      )}
    </Layout>
  );
}
