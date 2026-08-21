import React, { useEffect, useState } from 'react';
import axios from 'axios';
import { X, Flame } from 'lucide-react';

interface BakeModalProps {
    onClose: () => void;
}

export default function BakeModal({ onClose }: BakeModalProps) {
    const [products, setProducts] = useState<any[]>([]);
    const [warehouses, setWarehouses] = useState<any[]>([]);
    const [productId, setProductId] = useState('');
    const [warehouseId, setWarehouseId] = useState('');
    const [quantity, setQuantity] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [error, setError] = useState('');
    const [successMessage, setSuccessMessage] = useState('');

    useEffect(() => {
        Promise.all([
            axios.get('/api/pos/bake-products'),
            axios.get('/api/v1/production/warehouses'),
        ]).then(([productsResponse, warehousesResponse]) => {
            setProducts(productsResponse.data || []);
            setWarehouses(warehousesResponse.data || []);
            setWarehouseId(warehousesResponse.data?.[0]?.id || '');
        }).catch(() => setError('No se pudieron cargar las opciones de horneado.'));
    }, []);

    const handleBake = async (event: React.FormEvent) => {
        event.preventDefault();
        setError('');
        if (!productId || !warehouseId || !quantity || Number(quantity) <= 0) {
            setError('Seleccione el sabor, el almacén e ingrese una cantidad válida.');
            return;
        }

        setIsSubmitting(true);
        try {
            await axios.post('/api/pos/quick-bake', {
                product_id: productId,
                warehouse_id: warehouseId,
                quantity: Number(quantity),
            });
            setSuccessMessage(`Se hornearon ${quantity} unidades y el stock congelado fue descontado.`);
            setQuantity('');
        } catch (requestError: any) {
            setError(requestError.response?.data?.message || requestError.response?.data?.error || 'No fue posible registrar el horneado. Revise el stock congelado.');
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div className="bg-white rounded-3xl p-8 max-w-sm w-full shadow-2xl relative overflow-hidden">
                <button onClick={onClose} className="absolute top-4 right-4 text-gray-400 hover:text-gray-900" aria-label="Cerrar">
                    <X size={20} />
                </button>
                <h2 className="text-xl font-black text-gray-900 mb-2 flex items-center gap-2">
                    <Flame className="text-orange-500" /> Hornear galletas
                </h2>
                <p className="text-sm text-gray-500 mb-6">Solo aparecen recetas que transforman producto congelado en producto listo para vender.</p>

                {successMessage ? (
                    <div className="space-y-4">
                        <div className="bg-green-50 text-green-700 p-4 rounded-xl font-bold text-center">{successMessage}</div>
                        <button onClick={onClose} className="w-full border border-gray-200 py-3 rounded-xl font-bold">Cerrar</button>
                    </div>
                ) : (
                    <form onSubmit={handleBake} className="space-y-4">
                        {error && <div className="bg-red-50 text-red-600 p-3 rounded-lg text-sm font-medium">{error}</div>}
                        <div>
                            <label className="block text-sm font-bold text-gray-700 mb-2">Sabor / producto listo</label>
                            <select required value={productId} onChange={event => setProductId(event.target.value)} className="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="">Seleccionar receta de horneado...</option>
                                {products.map(product => <option key={product.id} value={product.id}>{product.name}</option>)}
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-bold text-gray-700 mb-2">Almacén</label>
                            <select required value={warehouseId} onChange={event => setWarehouseId(event.target.value)} className="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="">Seleccionar almacén...</option>
                                {warehouses.map(warehouse => <option key={warehouse.id} value={warehouse.id}>{warehouse.name}</option>)}
                            </select>
                        </div>
                        <div>
                            <label className="block text-sm font-bold text-gray-700 mb-2">Cantidad (unidades)</label>
                            <input required type="number" min="0.01" step="0.01" value={quantity} onChange={event => setQuantity(event.target.value)} placeholder="Ej.: 40" className="w-full px-4 py-3 rounded-xl border border-gray-200 text-xl font-bold" />
                        </div>
                        <button type="submit" disabled={isSubmitting || products.length === 0} className="w-full bg-orange-500 text-white py-4 rounded-xl font-bold hover:bg-orange-600 transition-colors disabled:bg-orange-300">
                            {isSubmitting ? 'Registrando...' : 'Hornear ahora'}
                        </button>
                    </form>
                )}
            </div>
        </div>
    );
}
