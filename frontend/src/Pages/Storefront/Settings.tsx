import { Head, Link, useForm } from '@inertiajs/react';
import { ExternalLink, Image, MessageCircle, Package, Tag } from 'lucide-react';
import { Layout } from '../../Shared/Layout';

type Settings = {
  hero_title: string;
  hero_subtitle: string | null;
  hero_button_label: string;
  hero_image_url: string | null;
  whatsapp_number: string | null;
};

export default function StorefrontSettings({ settings }: { settings: Settings }) {
  const form = useForm({
    hero_title: settings.hero_title || '',
    hero_subtitle: settings.hero_subtitle || '',
    hero_button_label: settings.hero_button_label || 'Ver productos',
    hero_image_url: settings.hero_image_url || '',
    whatsapp_number: settings.whatsapp_number || '',
  });

  return (
    <Layout breadcrumbs={[{ label: 'Tienda web' }]}>
      <Head title="Administrar tienda web" />
      <div className="mx-auto max-w-5xl space-y-6 p-6 md:p-8">
        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <p className="text-sm font-bold uppercase tracking-wider text-primary">Tienda web</p>
            <h1 className="mt-1 text-3xl font-black text-gray-900">Portada y campaña</h1>
            <p className="mt-2 text-gray-500">Los cambios se verán en la tienda pública, diseñada primero para celular.</p>
          </div>
          <a href="/tienda" target="_blank" rel="noreferrer" className="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-3 text-sm font-bold text-white">
            Ver tienda web <ExternalLink size={16} />
          </a>
        </div>

        <div className="grid gap-5 md:grid-cols-3">
          <Link href="/catalog/products?for_store=1" className="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm hover:border-primary/30">
            <Package className="mb-3 text-primary" size={22} /><h2 className="font-bold text-gray-900">Productos</h2><p className="mt-1 text-sm text-gray-500">Precio, foto, publicación y stock visible.</p>
          </Link>
          <Link href="/catalog/categories?for_store=1" className="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm hover:border-primary/30">
            <Tag className="mb-3 text-primary" size={22} /><h2 className="font-bold text-gray-900">Categorías</h2><p className="mt-1 text-sm text-gray-500">Ordena tortas, galletas, postres y más.</p>
          </Link>
          <div className="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm"><MessageCircle className="mb-3 text-primary" size={22} /><h2 className="font-bold text-gray-900">Entrega</h2><p className="mt-1 text-sm text-gray-500">El cliente enviará ubicación por WhatsApp y pagará Yango directamente.</p></div>
        </div>

        <form onSubmit={event => { event.preventDefault(); form.put('/storefront'); }} className="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm md:p-8">
          <div className="mb-6 flex items-center gap-3"><div className="rounded-xl bg-primary/10 p-3 text-primary"><Image size={22} /></div><div><h2 className="font-bold text-gray-900">Campaña principal</h2><p className="text-sm text-gray-500">Puedes reemplazarla cada vez que tengas una promoción.</p></div></div>
          <div className="grid gap-5 md:grid-cols-2">
            <label className="text-sm font-bold text-gray-700">Título<input required value={form.data.hero_title} onChange={e => form.setData('hero_title', e.target.value)} className="mt-2 w-full rounded-xl border-gray-200" /></label>
            <label className="text-sm font-bold text-gray-700">Texto del botón<input required value={form.data.hero_button_label} onChange={e => form.setData('hero_button_label', e.target.value)} className="mt-2 w-full rounded-xl border-gray-200" /></label>
            <label className="text-sm font-bold text-gray-700 md:col-span-2">Descripción<textarea value={form.data.hero_subtitle} onChange={e => form.setData('hero_subtitle', e.target.value)} rows={3} className="mt-2 w-full rounded-xl border-gray-200" /></label>
            <label className="text-sm font-bold text-gray-700 md:col-span-2">URL de imagen de portada<input type="url" value={form.data.hero_image_url} onChange={e => form.setData('hero_image_url', e.target.value)} placeholder="https://..." className="mt-2 w-full rounded-xl border-gray-200" /></label>
            <label className="text-sm font-bold text-gray-700 md:col-span-2">WhatsApp para recibir ubicación<input value={form.data.whatsapp_number} onChange={e => form.setData('whatsapp_number', e.target.value)} placeholder="5917XXXXXXX" className="mt-2 w-full rounded-xl border-gray-200" /></label>
          </div>
          <button disabled={form.processing} className="mt-7 rounded-xl bg-primary px-5 py-3 text-sm font-bold text-white disabled:opacity-60">{form.processing ? 'Guardando…' : 'Guardar portada'}</button>
        </form>
      </div>
    </Layout>
  );
}
