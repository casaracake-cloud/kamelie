import { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
  Award, Briefcase, Building2, ChevronRight, ExternalLink, Home,
  LayoutDashboard, LineChart, LogOut, Menu, Package, PackageSearch, Shield, Truck,
  Users, Wallet, X,
} from 'lucide-react';
import { AnimatePresence, motion } from 'framer-motion';

export interface Breadcrumb {
  label: string;
  url?: string;
}

type SharedAuth = {
  user?: { name: string; role: string };
  permissions?: string[];
};

export function Layout({ children, breadcrumbs = [] }: { children: React.ReactNode; breadcrumbs?: Breadcrumb[] }) {
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const { auth } = usePage<{ auth?: SharedAuth }>().props;
  const permissions = new Set(auth?.permissions ?? []);
  const can = (permission: string) => permissions.has(permission);
  const homeUrl = can('pos.access') ? '/pos' : '/dashboard';

  return (
    <div className="min-h-screen bg-gray-50/50 flex text-foreground font-sans selection:bg-primary/20">
      <AnimatePresence>
        {isMobileMenuOpen && (
          <motion.div
            initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/50 z-40 md:hidden"
            onClick={() => setIsMobileMenuOpen(false)}
          />
        )}
      </AnimatePresence>

      <aside className={`fixed inset-y-0 left-0 z-50 w-72 bg-white/90 backdrop-blur-xl border-r border-gray-200/60 shadow-2xl md:shadow-sm md:relative md:flex md:flex-col transition-transform duration-300 ease-in-out ${isMobileMenuOpen ? 'translate-x-0' : '-translate-x-full'} md:translate-x-0 overflow-y-auto flex flex-col`}>
        <div className="h-16 flex items-center justify-between px-6 border-b border-gray-100/50 flex-shrink-0 sticky top-0 bg-white/40 backdrop-blur-xl z-10">
          <Link href={homeUrl} className="text-2xl font-bold bg-gradient-to-r from-primary to-orange-400 bg-clip-text text-transparent tracking-tight">Kamelie</Link>
          <button className="md:hidden text-gray-500" onClick={() => setIsMobileMenuOpen(false)}><X size={24} /></button>
        </div>

        <nav className="flex-1 px-4 py-6 space-y-1">
          {can('pos.access') && (
            <div className="mb-6">
              <Link href="/pos" className="flex justify-center items-center gap-3 px-4 py-4 rounded-2xl bg-gradient-to-r from-green-500 to-emerald-600 text-white font-bold text-lg hover:from-green-600 hover:to-emerald-700 transition-all shadow-lg hover:shadow-xl hover:-translate-y-1 group">
                <LayoutDashboard size={24} className="group-hover:rotate-12 transition-transform" />
                <span className="tracking-wide">PUNTO DE VENTA</span>
              </Link>
            </div>
          )}

          {can('dashboard.view') && <NavItem href="/dashboard" icon={<LayoutDashboard size={20} />} label="Dashboard" />}
          {can('customers.manage') && <NavItem href="/personas" icon={<Users size={18} />} label="Personas" />}
          {can('attendance.view') && <NavItem href="/hr/employees" icon={<Briefcase size={18} />} label="RRHH / Personal" />}
          {can('attendance.self') && <NavItem href="/staff/my-profile" icon={<Award size={18} />} label="Mi Perfil (Asistencia)" />}
          {can('inventory.view') && <NavItem href="/inventory/stock" icon={<Package size={18} />} label="Insumos y stock" />}
          {can('catalog.view') && <NavItem href="/catalog" icon={<PackageSearch size={18} />} label="Catálogo de productos" />}

          {/* Toda cajera puede consultar la tienda pública, pero solo administración cambia su portada. */}
          <a href="/tienda" target="_blank" rel="noreferrer" className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500 hover:bg-gray-100/50 hover:text-gray-900 font-medium transition-all hover:translate-x-1">
            <ExternalLink size={18} /> Tienda web
          </a>

          {can('purchasing.view') && <NavItem href="/compras" icon={<Truck size={18} />} label="Compras" />}
          {can('production.view') && <NavItem href="/produccion" icon={<LayoutDashboard size={18} />} label="Producción" />}
          {can('finance.view') && <NavItem href="/finanzas" icon={<Wallet size={18} />} label="Finanzas" />}
          {can('ai.use') && <NavItem href="/ai-assistant" icon={<LineChart size={18} />} label="Inteligencia" />}
          {can('organization.manage') && <NavItem href="/organization" icon={<Building2 size={18} />} label="Configuración" />}
          {can('users.view') && <NavItem href="/settings/users" icon={<Shield size={18} />} label="Usuarios y Accesos" />}
        </nav>

        <div className="p-4 border-t border-gray-100 flex-shrink-0 bg-white/40 backdrop-blur-xl sticky bottom-0">
          <Link href="/logout" method="post" as="button" className="flex items-center justify-center gap-3 px-3 py-2.5 w-full rounded-xl text-red-600 hover:bg-red-50 font-medium transition-all hover:scale-[1.02]">
            <LogOut size={18} /> Cerrar Sesión
          </Link>
        </div>
      </aside>

      <main className="flex-1 flex flex-col h-screen overflow-hidden">
        <header className="h-16 bg-white/70 backdrop-blur-xl border-b border-gray-200/60 flex items-center justify-between px-8 shadow-sm flex-shrink-0 z-10">
          <div className="flex items-center gap-4">
            <button className="md:hidden text-gray-500 hover:text-gray-900 transition-colors" onClick={() => setIsMobileMenuOpen(true)}><Menu size={24} /></button>
            {breadcrumbs.length > 0 && (
              <div className="hidden md:flex items-center gap-2 text-sm">
                <Link href={homeUrl} className="text-gray-400 hover:text-primary transition-colors"><Home size={16} /></Link>
                {breadcrumbs.map((bc, index) => (
                  <div key={index} className="flex items-center gap-2">
                    <ChevronRight size={14} className="text-gray-300" />
                    {bc.url ? <Link href={bc.url} className="text-gray-500 hover:text-primary font-medium transition-colors">{bc.label}</Link> : <span className="text-gray-800 font-semibold">{bc.label}</span>}
                  </div>
                ))}
              </div>
            )}
          </div>
          <div className="w-9 h-9 rounded-full bg-primary text-primary-foreground flex items-center justify-center font-bold shadow-md shadow-primary/20" title={auth?.user?.name}>
            {auth?.user?.name?.charAt(0).toUpperCase() ?? 'U'}
          </div>
        </header>
        <div className="flex-1 overflow-auto relative">
          <div className="absolute top-0 left-0 w-full h-96 bg-gradient-to-b from-primary/5 to-transparent -z-10 pointer-events-none rounded-t-3xl" />
          {children}
        </div>
      </main>
    </div>
  );
}

function NavItem({ href, icon, label }: { href: string; icon: React.ReactNode; label: string }) {
  return (
    <Link href={href} className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-gray-500 hover:bg-gray-100/50 hover:text-gray-900 font-medium transition-all hover:translate-x-1">
      {icon} {label}
    </Link>
  );
}
