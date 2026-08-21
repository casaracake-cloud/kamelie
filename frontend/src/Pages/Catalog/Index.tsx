import { Head, Link } from '@inertiajs/react';
import { PackageSearch, Tag, Scale, ListTree, Banknote } from 'lucide-react';

export default function CatalogIndex() {
  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Catálogo de Productos" />
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center">
              <PackageSearch size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Catálogo Global</h1>
              <p className="text-gray-500">Gestiona productos, variantes, categorías y listas de precios para toda la empresa.</p>
            </div>
          </div>
          <button className="px-4 py-2 bg-gray-900 text-white text-sm font-medium rounded-lg hover:bg-gray-800 transition-colors">
            + Nuevo Producto
          </button>
        </div>

        {/* Catalog Sections Grid */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          
          {/* Products */}
          <Link href="/catalog/products" className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer block">
            <div className="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
              <PackageSearch size={24} />
            </div>
            <h2 className="text-lg font-bold text-gray-900 mb-2">Productos y Variantes</h2>
            <p className="text-sm text-gray-500">Plantillas base y SKUs físicos que manejan stock.</p>
          </Link>

          {/* Categories */}
          <Link href="/catalog/categories" className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer block">
            <div className="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-4">
              <ListTree size={24} />
            </div>
            <h2 className="text-lg font-bold text-gray-900 mb-2">Categorías</h2>
            <p className="text-sm text-gray-500">Jerarquía y agrupación de productos.</p>
          </Link>

          {/* Brands */}
          <Link href="/catalog/brands" className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer block">
            <div className="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
              <Tag size={24} />
            </div>
            <h2 className="text-lg font-bold text-gray-900 mb-2">Marcas</h2>
            <p className="text-sm text-gray-500">Catálogo de marcas registradas.</p>
          </Link>

          {/* Units */}
          <Link href="/catalog/units" className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer block">
            <div className="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
              <Scale size={24} />
            </div>
            <h2 className="text-lg font-bold text-gray-900 mb-2">Unidades de Medida</h2>
            <p className="text-sm text-gray-500">Kilos, litros, piezas, cajas, pallets.</p>
          </Link>

          {/* Price Lists */}
          <Link href="/catalog/price-lists" className="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-md transition-shadow cursor-pointer block">
            <div className="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4">
              <Banknote size={24} />
            </div>
            <h2 className="text-lg font-bold text-gray-900 mb-2">Listas de Precios</h2>
            <p className="text-sm text-gray-500">Definición de precios por tarifa (Mayorista, Minorista).</p>
          </Link>
          
        </div>
      </div>
    </div>
  );
}
