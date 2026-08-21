import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { Scissors, X } from 'lucide-react';

interface CakeSliceModalProps {
    onClose: () => void;
    onCompleted: () => void;
}

export default function CakeSliceModal({ onClose, onCompleted }: CakeSliceModalProps) {
    const [products, setProducts] = useState<any[]>([]);
    const [warehouses, setWarehouses] = useState<any[]>([]);
    const [productId, setProductId] = useState('');
    const [warehouseId, setWarehouseId] = useState('');
    const [wholeCakes, setWholeCakes] = useState('1');
    const [error, setError] = useState('');
    const [success, setSuccess] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        Promise.all([axios.get('/api/pos/cake-portion-products'), axios.get('/api/v1/production/warehouses')])
            .then(([portionResponse, warehouseResponse]) => {
                setProducts(portionResponse.data || []);
                setWarehouses(warehouseResponse.data || []);
                setWarehouseId(warehouseResponse.data?.[0]?.id || '');
            })
            .catch(() => setError('No se pudieron cargar las tortas ni los almacenes.'));
    }, []);

    const selected = products.find((product) => product.id === productId);
    const output = selected ? Number(wholeCakes || 0) * Number(selected.portions_per_cake || 0) : 0;

    const submit = async (event: React.FormEvent) => {
        event.preventDefault();
        setError('');
        if (!productId || !warehouseId || Number(wholeCakes) < 1) {
            setError('Seleccione la torta, el almacén e indique cuántas tortas completas cortará.');
            return;
        }
        setSaving(true);
        try {
            const response = await axios.post('/api/pos/cut-cake', {
                portion_product_id: productId,
                warehouse_id: warehouseId,
                whole_cakes: Number(wholeCakes),
            });
            setSuccess(response.data?.message || 'Las porciones se registraron correctamente.');
            await onCompleted();
        } catch (requestError: any) {
            setError(requestError.response?.data?.message || 'No fue posible cortar la torta. Verifique que haya tortas completas en stock.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm">
            <div className="relative w-full max-w-sm overflow-hidden rounded-3xl bg-white p-8 shadow-2xl">
                <button onClick={onClose} className="absolute right-4 top-4 text-gray-400 hover:text-gray-900" aria-label="Cerrar"><X size={20} /></button>
                <h2 className="mb-2 flex items-center gap-2 text-xl font-black text-gray-900"><Scissors className="text-violet-600" /> Cortar torta</h2>
                <p className="mb-6 text-sm text-gray-500">Convierte una torta completa ya lista en porciones para vender. No usa insumos ni crea productos duplicados.</p>
                {success ? <div className="space-y-4"><div className="rounded-xl bg-green-50 p-4 text-center font-bold text-green-700">{success}</div><button onClick={onClose} className="w-full rounded-xl border border-gray-200 py-3 font-bold">Cerrar</button></div> : (
                    <form onSubmit={submit} className="space-y-4">
                        {error && <div className="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-600">{error}</div>}
                        <div><label className="mb-2 block text-sm font-bold text-gray-700">Producto de porción</label><select required value={productId} onChange={(event) => setProductId(event.target.value)} className="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3"><option value="">Seleccionar torta...</option>{products.map((product) => <option key={product.id} value={product.id}>{product.whole_cake_name} → {product.portions_per_cake} porciones</option>)}</select></div>
                        <div><label className="mb-2 block text-sm font-bold text-gray-700">Almacén</label><select required value={warehouseId} onChange={(event) => setWarehouseId(event.target.value)} className="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3"><option value="">Seleccionar almacén...</option>{warehouses.map((warehouse) => <option key={warehouse.id} value={warehouse.id}>{warehouse.name}</option>)}</select></div>
                        <div><label className="mb-2 block text-sm font-bold text-gray-700">Tortas completas a cortar</label><input required type="number" min="1" step="1" value={wholeCakes} onChange={(event) => setWholeCakes(event.target.value)} className="w-full rounded-xl border border-gray-200 px-4 py-3 text-xl font-bold" /></div>
                        {selected && <div className="rounded-xl border border-violet-100 bg-violet-50 p-3 text-sm text-violet-800">Se ingresarán <strong>{output}</strong> porciones de <strong>{selected.name}</strong> a Bs. {Number(selected.price).toFixed(2)} cada una.</div>}
                        <button type="submit" disabled={saving || products.length === 0} className="w-full rounded-xl bg-violet-600 py-4 font-bold text-white transition-colors hover:bg-violet-700 disabled:bg-violet-300">{saving ? 'Cortando...' : 'Registrar porciones'}</button>
                    </form>
                )}
            </div>
        </div>
    );
}
