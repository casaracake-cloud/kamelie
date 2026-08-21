import { Head } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Users, Filter, Star, Search, CreditCard, ChevronRight, X } from 'lucide-react';

export default function CRMIndex() {
  const [profiles, setProfiles] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [showSegments, setShowSegments] = useState(false);
  const [segment, setSegment] = useState('');
  const [selectedProfile, setSelectedProfile] = useState<any | null>(null);

  useEffect(() => {
    fetch('/api/v1/crm/profiles')
      .then(res => res.json())
      .then(data => {
        setProfiles(data.data || []);
        setLoading(false);
      });
  }, []);

  const getSegmentColor = (segment: string) => {
    switch (segment) {
      case 'VIP': return 'bg-purple-100 text-purple-800 border-purple-200';
      case 'Frequent': return 'bg-emerald-100 text-emerald-800 border-emerald-200';
      case 'New': return 'bg-blue-100 text-blue-800 border-blue-200';
      case 'Inactive': return 'bg-gray-100 text-gray-800 border-gray-200';
      default: return 'bg-gray-100 text-gray-800';
    }
  };

  const visibleProfiles = profiles.filter(profile => {
    const matchesSearch = `${profile.customer_id} ${profile.preferred_payment_method || ''}`.toLowerCase().includes(search.toLowerCase());
    return matchesSearch && (!segment || profile.customer_segment === segment);
  });

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Customer 360" />
      
      <div className="max-w-7xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center">
              <Users size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Visión Customer 360</h1>
              <p className="text-gray-500">Perfiles comerciales, estadísticas y preferencias.</p>
            </div>
          </div>
        </div>

        <div className="bg-white p-4 rounded-xl shadow-sm border border-gray-100 mb-6 flex gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" size={18} />
            <input 
              type="text" 
              placeholder="Buscar por cliente o ID..." 
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              className="w-full pl-10 pr-4 py-2 bg-gray-50 border-none rounded-lg focus:ring-2 focus:ring-sky-100 outline-none text-sm"
            />
          </div>
          <button onClick={() => setShowSegments(!showSegments)} className="px-4 py-2 bg-gray-50 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100 transition-colors flex items-center gap-2 border border-gray-200">
            <Filter size={16} />
            {segment || 'Segmentos'}
          </button>
        </div>
        {showSegments && (
          <div className="mb-6 flex flex-wrap gap-2 rounded-xl border border-gray-100 bg-white p-3 shadow-sm">
            {['', 'VIP', 'Frequent', 'New', 'Inactive'].map(value => (
              <button key={value || 'all'} onClick={() => { setSegment(value); setShowSegments(false); }} className={`rounded-lg px-3 py-2 text-sm font-medium ${segment === value ? 'bg-sky-600 text-white' : 'bg-gray-50 text-gray-700 hover:bg-gray-100'}`}>
                {value || 'Todos'}
              </button>
            ))}
          </div>
        )}

        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
          {loading ? (
            <p>Cargando perfiles...</p>
          ) : visibleProfiles.map(profile => (
            <div key={profile.id} className="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group overflow-hidden">
              <div className="p-6">
                <div className="flex justify-between items-start mb-4">
                  <div className="flex items-center gap-3">
                    <div className="w-12 h-12 rounded-full bg-gradient-to-br from-sky-100 to-indigo-100 flex items-center justify-center font-bold text-sky-700 text-lg border border-sky-200">
                      {profile.customer_id.substring(0,2).toUpperCase()}
                    </div>
                    <div>
                      <h3 className="font-bold text-gray-900">Cliente {profile.customer_id.substring(0,6)}</h3>
                      <p className="text-xs text-gray-500 flex items-center gap-1">
                        <CreditCard size={12} /> {profile.preferred_payment_method || 'N/A'}
                      </p>
                    </div>
                  </div>
                  <span className={`px-2.5 py-1 rounded-full text-xs font-semibold border ${getSegmentColor(profile.customer_segment)}`}>
                    {profile.customer_segment}
                  </span>
                </div>

                <div className="grid grid-cols-2 gap-4 mb-4 p-4 bg-gray-50 rounded-lg">
                  <div>
                    <p className="text-xs text-gray-500 font-medium">Ticket Promedio</p>
                    <p className="text-lg font-bold text-gray-900">Bs. {Number(profile.average_ticket).toFixed(2)}</p>
                  </div>
                  <div>
                    <p className="text-xs text-gray-500 font-medium">Total Compras</p>
                    <p className="text-lg font-bold text-gray-900">{profile.total_purchases}</p>
                  </div>
                </div>

                <div className="space-y-2">
                  <div className="flex items-center gap-2 text-sm text-gray-600">
                    <Star size={16} className="text-yellow-400 fill-yellow-400" />
                    <span>Nivel Lealtad: <strong className="text-gray-900">Nivel {profile.loyalty_level}</strong></span>
                  </div>
                </div>
              </div>
              <button onClick={() => setSelectedProfile(profile)} className="block w-full py-3 bg-gray-50 border-t border-gray-100 text-center text-sm font-medium text-sky-700 hover:bg-sky-50 transition-colors flex items-center justify-center gap-1">
                Ver Perfil 360 <ChevronRight size={16} />
              </button>
            </div>
          ))}
          
          {visibleProfiles.length === 0 && !loading && (
            <div className="col-span-full flex flex-col items-center justify-center p-12 bg-white rounded-xl border border-dashed border-gray-300">
              <Users className="h-12 w-12 text-gray-300 mb-4" />
              <h3 className="text-lg font-medium text-gray-900">No hay perfiles</h3>
              <p className="text-gray-500 text-center max-w-sm mt-1">
                Los perfiles se crearán automáticamente al procesar ventas.
              </p>
            </div>
          )}
        </div>
      </div>
      {selectedProfile && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4">
          <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <div className="mb-5 flex items-start justify-between"><div><p className="text-xs font-bold uppercase tracking-widest text-gray-400">Perfil 360</p><h2 className="mt-1 text-xl font-bold text-gray-900">Cliente {selectedProfile.customer_id.substring(0, 8)}</h2></div><button onClick={() => setSelectedProfile(null)} className="rounded-lg p-2 text-gray-400 hover:bg-gray-100"><X size={18} /></button></div>
            <div className="space-y-3 text-sm"><p><span className="text-gray-500">Segmento:</span> <strong>{selectedProfile.customer_segment}</strong></p><p><span className="text-gray-500">Ticket promedio:</span> <strong>Bs. {Number(selectedProfile.average_ticket).toFixed(2)}</strong></p><p><span className="text-gray-500">Compras:</span> <strong>{selectedProfile.total_purchases}</strong></p><p><span className="text-gray-500">Pago preferido:</span> <strong>{selectedProfile.preferred_payment_method || 'No registrado'}</strong></p></div>
          </div>
        </div>
      )}
    </div>
  );
}
