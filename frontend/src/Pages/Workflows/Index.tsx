import { Head } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import { Settings, Zap, Play } from 'lucide-react';

export default function WorkflowsIndex() {
  const [workflows, setWorkflows] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch('/api/v1/workflows')
      .then(res => res.json())
      .then(data => {
        setWorkflows(data.data || []);
        setLoading(false);
      })
      .catch(() => setLoading(false));
  }, []);

  return (
    <div className="min-h-screen bg-gray-50 p-8">
      <Head title="Workflows & Automatizaciones" />
      
      <div className="max-w-6xl mx-auto">
        <div className="flex items-center justify-between mb-8">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center">
              <Zap size={24} />
            </div>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">Automatizaciones</h1>
              <p className="text-gray-500">Reglas de negocio y flujos reactivos basados en eventos.</p>
            </div>
          </div>
          <button className="px-4 py-2 bg-rose-600 text-white text-sm font-medium rounded-lg hover:bg-rose-700 transition-colors shadow-sm">
            Crear Regla
          </button>
        </div>

        {loading ? (
          <p className="text-gray-500">Cargando workflows...</p>
        ) : workflows.length === 0 ? (
          <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
            <Zap className="mx-auto h-12 w-12 text-gray-300 mb-4" />
            <h3 className="text-lg font-medium text-gray-900 mb-2">No hay automatizaciones configuradas</h3>
            <p className="text-gray-500 mb-6">Empieza creando tu primera regla de negocio.</p>
            <button className="px-4 py-2 bg-rose-600 text-white text-sm font-medium rounded-lg hover:bg-rose-700 transition-colors">
              Crear Regla
            </button>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {workflows.map(wf => (
              <div key={wf.id} className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition-shadow">
                <div className="flex justify-between items-start mb-4">
                  <h3 className="text-lg font-bold text-gray-900">{wf.name}</h3>
                  <span className={`px-2.5 py-1 rounded-full text-xs font-semibold ${wf.status === 'Active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}`}>
                    {wf.status}
                  </span>
                </div>
                <p className="text-sm text-gray-500 mb-4 line-clamp-2">{wf.description || 'Sin descripción'}</p>
                <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 mb-4">
                  <p className="text-xs text-gray-500 uppercase font-semibold mb-1">Trigger Event</p>
                  <p className="text-sm font-mono text-indigo-700">{wf.trigger_event}</p>
                </div>
                <div className="flex items-center justify-between border-t border-gray-100 pt-4">
                  <button className="text-sm font-medium text-gray-600 hover:text-gray-900 flex items-center gap-1">
                    <Settings size={16} /> Editar
                  </button>
                  <button className="text-sm font-medium text-rose-600 hover:text-rose-800 flex items-center gap-1">
                    <Play size={16} /> Probar
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
