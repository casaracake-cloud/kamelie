import { Head, usePage } from '@inertiajs/react';
import { AlertTriangle, Boxes, Edit2, ImageOff, PackageCheck, PackagePlus, Search, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import axios from 'axios';

type StockLevel = any;
type ReceiptMode = 'materials' | 'finished';
type Receipt = { variant_id: string; warehouse_id: string; quantity: string; unit_cost: string; notes: string };

type InventoryItem = {
  id: string;
  variantId: string;
  warehouseId: string;
  name: string;
  sku: string;
  category: string;
  imageUrl: string | null;
  unit: string;
  unitName: string;
  quantity: number;
  reserved: number;
  available: number;
  averageCost: number;
};

const currency = (value: number) => `Bs. ${Number(value || 0).toFixed(2)}`;

function stockReference(unit: string) {
  const normalized = unit.toLowerCase();
  if (normalized === 'kg' || normalized.includes('kilo')) return 10;
  if (normalized === 'g' || normalized.includes('gram')) return 1000;
  if (normalized === 'l' || normalized.includes('litro')) return 5;
  return 10;
}

function formatQuantity(value: number) {
  return Number.isInteger(value) ? String(value) : value.toFixed(2).replace(/0+$/, '').replace(/\.$/, '');
}

export default function Stock() {
  const { auth } = usePage<{ auth?: { permissions?: string[] } }>().props;
  const permissions = auth?.permissions ?? [];
  const canIssueStock = permissions.includes('inventory.issue');
  const canReceiveStock = permissions.includes('inventory.receive');

  const [levels, setLevels] = useState<StockLevel[]>([]);
  const [products, setProducts] = useState<any[]>([]);
  const [warehouses, setWarehouses] = useState<any[]>([]);
  const [search, setSearch] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('Todos');
  const [isAdjustModalOpen, setIsAdjustModalOpen] = useState(false);
  const [isReceiveModalOpen, setIsReceiveModalOpen] = useState(false);
  const [receiptMode, setReceiptMode] = useState<ReceiptMode>('materials');
  const [adjustingItem, setAdjustingItem] = useState<InventoryItem | null>(null);
  const [newStockQuantity, setNewStockQuantity] = useState(0);
  const [receipt, setReceipt] = useState<Receipt>({ variant_id: '', warehouse_id: '', quantity: '', unit_cost: '', notes: '' });

  const availableVariants = useMemo(() => products.flatMap((product: any) => {
    const baseUnit = product.base_unit || product.baseUnit;
    return (product.variants || []).map((variant: any) => ({
      id: variant.id,
      productType: product.product_type || 'FinishedGood',
      basePrice: Number(product.base_price || 0),
      label: `${product.name}${variant.name && variant.name !== 'Estandar' ? ` — ${variant.name}` : ''}${variant.sku ? ` (${variant.sku})` : ''}`,
      unitName: baseUnit?.name || 'unidad',
      unitAbbreviation: baseUnit?.abbreviation || 'un.',
    }));
  }), [products]);

  const receiptVariants = useMemo(() => availableVariants.filter((variant) => receiptMode === 'finished'
    ? variant.productType === 'FinishedGood'
    : variant.productType === 'RawMaterial' || variant.productType === 'SemiFinished'
  ), [availableVariants, receiptMode]);

  const selectedReceiptVariant = useMemo(
    () => availableVariants.find((variant) => variant.id === receipt.variant_id),
    [availableVariants, receipt.variant_id],
  );
  const receiptUnit = selectedReceiptVariant?.unitAbbreviation || 'un.';
  const receiptUnitName = selectedReceiptVariant?.unitName || 'unidad';
  const receiptTotal = (Number(receipt.quantity) || 0) * (Number(receipt.unit_cost) || 0);
  const previousCost = selectedReceiptVariant
    ? Number(levels.find((item) => item.variant_id === selectedReceiptVariant.id)?.average_unit_cost || 0)
    : 0;

  const inventoryItems = useMemo<InventoryItem[]>(() => {
    const materials = products.filter((product) => product.product_type === 'RawMaterial' || product.product_type === 'SemiFinished');
    const sourceProducts = materials.length ? materials : products;

    return sourceProducts.flatMap((product: any) => {
      const baseUnit = product.base_unit || product.baseUnit || {};
      return (product.variants || []).map((variant: any) => {
        const variantLevels = levels.filter((level) => level.variant_id === variant.id);
        const quantity = variantLevels.reduce((total, level) => total + Number(level.quantity_on_hand || 0), 0);
        const reserved = variantLevels.reduce((total, level) => total + Number(level.quantity_reserved || 0), 0);
        const value = variantLevels.reduce((total, level) => total + Number(level.quantity_on_hand || 0) * Number(level.average_unit_cost || 0), 0);
        const firstLevel = variantLevels[0];
        return {
          id: variant.id,
          variantId: variant.id,
          warehouseId: firstLevel?.warehouse_id || warehouses[0]?.id || '',
          name: product.name,
          sku: variant.sku || '',
          category: product.category?.name || 'Sin categoría',
          imageUrl: product.image_url || null,
          unit: baseUnit.abbreviation || 'un.',
          unitName: baseUnit.name || 'unidades',
          quantity,
          reserved,
          available: Math.max(quantity - reserved, 0),
          averageCost: quantity > 0 ? value / quantity : 0,
        };
      });
    });
  }, [products, levels, warehouses]);

  const categories = useMemo(() => ['Todos', ...Array.from(new Set(inventoryItems.map((item) => item.category))).sort((a, b) => a.localeCompare(b))], [inventoryItems]);
  const visibleItems = useMemo(() => {
    const term = search.trim().toLocaleLowerCase();
    return inventoryItems.filter((item) => {
      const matchesCategory = selectedCategory === 'Todos' || item.category === selectedCategory;
      const matchesSearch = !term || [item.name, item.sku, item.category].some((value) => value.toLocaleLowerCase().includes(term));
      return matchesCategory && matchesSearch;
    }).sort((a, b) => a.name.localeCompare(b.name));
  }, [inventoryItems, search, selectedCategory]);

  const criticalItems = useMemo(() => visibleItems.filter((item) => item.available <= stockReference(item.unit) * 0.2).sort((a, b) => a.available - b.available).slice(0, 8), [visibleItems]);

  useEffect(() => {
    void fetchLevels();
    void fetchReceiptOptions();
  }, []);

  const fetchLevels = async () => {
    try {
      const response = await axios.get('/api/v1/inventory/levels', { params: { per_page: 250 } });
      setLevels(response.data.data || []);
    } catch (error) {
      console.error('Error fetching stock levels:', error);
    }
  };

  const fetchReceiptOptions = async () => {
    try {
      const response = await axios.get('/api/v1/inventory/receivable-items');
      setProducts(response.data.products || []);
      setWarehouses(response.data.warehouses || []);
    } catch (error) {
      console.error('Error fetching receipt options:', error);
    }
  };

  const apiError = (error: unknown, fallback: string) =>
    axios.isAxiosError(error) ? error.response?.data?.message || fallback : fallback;

  const openReceipt = (mode: ReceiptMode, item?: InventoryItem) => {
    setReceiptMode(mode);
    setReceipt({
      variant_id: item?.variantId || '',
      warehouse_id: item?.warehouseId || warehouses[0]?.id || '',
      quantity: '',
      unit_cost: item?.averageCost ? String(item.averageCost) : '',
      notes: '',
    });
    setIsReceiveModalOpen(true);
  };

  const closeReceipt = () => {
    setIsReceiveModalOpen(false);
    setReceipt({ variant_id: '', warehouse_id: '', quantity: '', unit_cost: '', notes: '' });
  };

  const chooseReceiptVariant = (variantId: string) => {
    const latestCost = Number(levels.find((item) => item.variant_id === variantId)?.average_unit_cost || 0);
    setReceipt((current) => ({ ...current, variant_id: variantId, unit_cost: latestCost > 0 ? String(latestCost) : '' }));
  };

  const handleAdjustClick = (item: InventoryItem) => {
    setAdjustingItem(item);
    setNewStockQuantity(item.quantity);
    setIsAdjustModalOpen(true);
  };

  const handleAdjustSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    if (!adjustingItem) return;
    const diff = newStockQuantity - adjustingItem.quantity;
    if (diff === 0) return setIsAdjustModalOpen(false);
    if (diff < 0 && !canIssueStock) return alert('Solo puedes registrar ingresos de stock. Solicita una corrección al administrador.');
    try {
      const common = {
        variant_id: adjustingItem.variantId,
        warehouse_id: adjustingItem.warehouseId,
        quantity: Math.abs(diff),
        type: 'STOCK_ADJUSTMENT',
        reference_type: 'manual_adjustment',
        reference_id: crypto.randomUUID(),
        reference_number: 'AJUSTE-MANUAL',
      };
      if (diff > 0) await axios.post('/api/v1/inventory/receive', { ...common, unit_cost: adjustingItem.averageCost || 0 });
      else await axios.post('/api/v1/inventory/issue', common);
      setIsAdjustModalOpen(false);
      await fetchLevels();
      alert('Ajuste de stock guardado correctamente.');
    } catch (error) {
      console.error('Error adjusting stock:', error);
      alert(apiError(error, 'No se pudo guardar el ajuste de stock.'));
    }
  };

  const handleReceiveSubmit = async (event: React.FormEvent) => {
    event.preventDefault();
    try {
      await axios.post('/api/v1/inventory/receive', {
        variant_id: receipt.variant_id,
        warehouse_id: receipt.warehouse_id,
        quantity: Number(receipt.quantity),
        unit_cost: Number(receipt.unit_cost || 0),
        type: 'STOCK_ADJUSTMENT',
        reference_type: receiptMode === 'finished' ? 'ready_product_receipt' : 'stock_receipt',
        reference_id: crypto.randomUUID(),
        reference_number: `ING-${new Date().toISOString().slice(0, 10)}-${Date.now()}`,
      });
      closeReceipt();
      await fetchLevels();
      alert(receiptMode === 'finished' ? 'Producto listo ingresado al stock de venta.' : 'Ingreso de insumo registrado correctamente.');
    } catch (error) {
      console.error('Error receiving stock:', error);
      alert(apiError(error, 'No se pudo registrar el ingreso de stock. Revisa los datos e inténtalo nuevamente.'));
    }
  };

  return (
    <div className="min-h-screen bg-[#f8f7fb] p-4 sm:p-8">
      <Head title="Insumos y niveles" />
      <div className="mx-auto max-w-7xl">
        <header className="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-3">
            <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-100 text-violet-700"><Boxes size={25} /></div>
            <div>
              <p className="text-xs font-bold uppercase tracking-[0.16em] text-violet-600">Bodega</p>
              <h1 className="text-2xl font-bold tracking-tight text-slate-950">Insumos y niveles</h1>
              <p className="mt-1 text-sm text-slate-500">Busca, revisa niveles y registra lo que llega a bodega.</p>
            </div>
          </div>
          <div className="flex flex-wrap gap-2">
            {canReceiveStock && <button onClick={() => openReceipt('finished')} className="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"><PackageCheck size={18} />Producto listo</button>}
            {canReceiveStock && <button onClick={() => openReceipt('materials')} className="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700"><PackagePlus size={18} />Registrar insumo</button>}
          </div>
        </header>

        <section className="mb-6 rounded-2xl border border-violet-100 bg-white p-4 shadow-sm sm:p-5">
          <div className="relative">
            <Search className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" size={19} />
            <input value={search} onChange={(event) => setSearch(event.target.value)} type="search" placeholder="Buscar insumos por nombre, código o categoría..." className="w-full rounded-xl bg-slate-50 py-3 pl-11 pr-4 text-sm text-slate-800 outline-none ring-1 ring-slate-100 transition focus:bg-white focus:ring-2 focus:ring-violet-200" />
          </div>
          <div className="mt-4 flex gap-2 overflow-x-auto pb-1" aria-label="Filtros por categoría">
            {categories.map((category) => <button key={category} onClick={() => setSelectedCategory(category)} className={`shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition ${selectedCategory === category ? 'bg-violet-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-violet-200 hover:text-violet-700'}`}>{category}</button>)}
          </div>
        </section>

        <section className="mb-7">
          <div className="mb-3 flex items-end justify-between gap-4">
            <div><h2 className="text-lg font-bold text-slate-950">Stock crítico</h2><p className="text-sm text-slate-500">Insumos bajo el 20% de su nivel de referencia.</p></div>
            <span className="rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700">{criticalItems.length} por revisar</span>
          </div>
          {criticalItems.length ? <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            {criticalItems.map((item) => <CriticalCard key={item.id} item={item} onAdd={() => openReceipt('materials', item)} />)}
          </div> : <div className="rounded-2xl border border-dashed border-emerald-200 bg-emerald-50/50 px-5 py-6 text-center text-sm text-emerald-800">Todo está por encima del nivel crítico para los filtros seleccionados.</div>}
        </section>

        <section>
          <div className="mb-3 flex items-center justify-between"><div><h2 className="text-lg font-bold text-slate-950">Inventario</h2><p className="text-sm text-slate-500">{visibleItems.length} insumos visibles. La barra muestra el nivel disponible por unidad.</p></div></div>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {visibleItems.map((item) => <InventoryCard key={item.id} item={item} canIssueStock={canIssueStock} canReceiveStock={canReceiveStock} onAdd={() => openReceipt('materials', item)} onAdjust={() => handleAdjustClick(item)} />)}
          </div>
          {!visibleItems.length && <div className="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-12 text-center"><p className="font-semibold text-slate-700">No encontramos insumos con ese filtro.</p><p className="mt-1 text-sm text-slate-500">Prueba otra búsqueda o registra el primer insumo.</p></div>}
        </section>
      </div>

      {isAdjustModalOpen && adjustingItem && <Modal title="Ajustar stock" onClose={() => setIsAdjustModalOpen(false)}><form onSubmit={handleAdjustSubmit} className="space-y-4"><div><p className="text-sm text-slate-500">Producto</p><p className="font-bold text-slate-950">{adjustingItem.name}</p></div><div><p className="text-sm text-slate-500">Existencia actual</p><p className="font-bold text-slate-950">{formatQuantity(adjustingItem.quantity)} {adjustingItem.unit}</p></div><div><label className="mb-1 block text-sm font-medium text-slate-700">Cantidad real correcta ({adjustingItem.unit})</label><input type="number" min="0" step="0.01" required value={newStockQuantity} onChange={(event) => setNewStockQuantity(Number(event.target.value) || 0)} className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200" /></div><ModalActions onCancel={() => setIsAdjustModalOpen(false)} label="Guardar ajuste" /></form></Modal>}

      {isReceiveModalOpen && <Modal title={receiptMode === 'finished' ? 'Ingresar producto listo' : 'Registrar ingreso de insumo'} onClose={closeReceipt} subtitle={receiptMode === 'finished' ? 'Aumenta el stock de venta de un producto existente.' : 'Registra la compra o llegada de materia prima a bodega.'}><form onSubmit={handleReceiveSubmit} className="space-y-4"><div><label className="mb-1 block text-sm font-medium text-slate-700">{receiptMode === 'finished' ? 'Producto listo *' : 'Insumo *'}</label><select required value={receipt.variant_id} onChange={(event) => chooseReceiptVariant(event.target.value)} className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200"><option value="">Selecciona un producto...</option>{receiptVariants.map((variant) => <option key={variant.id} value={variant.id}>{variant.label} — {variant.unitAbbreviation}</option>)}</select></div>{selectedReceiptVariant && <div className="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-sm"><p className="font-semibold text-violet-950">Unidad registrada: {receiptUnitName} ({receiptUnit})</p><p className="mt-1 text-violet-800">La cantidad y el costo se guardarán por {receiptUnit}. No mezcles kilogramos con gramos.</p>{previousCost > 0 && <p className="mt-2 text-violet-800">Costo anterior sugerido: {currency(previousCost)} por {receiptUnit}.</p>}</div>}<div><label className="mb-1 block text-sm font-medium text-slate-700">Almacén *</label><select required value={receipt.warehouse_id} onChange={(event) => setReceipt({ ...receipt, warehouse_id: event.target.value })} className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200"><option value="">Selecciona el almacén...</option>{warehouses.map((warehouse) => <option key={warehouse.id} value={warehouse.id}>{warehouse.name}</option>)}</select></div><div className="grid grid-cols-2 gap-4"><div><label className="mb-1 block text-sm font-medium text-slate-700">Cantidad ({receiptUnit}) *</label><input required min="0.01" step="0.01" type="number" value={receipt.quantity} onChange={(event) => setReceipt({ ...receipt, quantity: event.target.value })} placeholder="Ej. 5" className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200" /></div><div><label className="mb-1 block text-sm font-medium text-slate-700">Costo por {receiptUnit} (Bs.) *</label><input required min="0" step="0.01" type="number" value={receipt.unit_cost} onChange={(event) => setReceipt({ ...receipt, unit_cost: event.target.value })} placeholder="Ej. 8.50" className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200" /></div></div>{selectedReceiptVariant && <div className="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm"><span className="text-slate-600">Costo total del ingreso</span><span className="text-base font-bold text-slate-950">{currency(receiptTotal)}</span></div>}<div><label className="mb-1 block text-sm font-medium text-slate-700">Nota (opcional)</label><input value={receipt.notes} onChange={(event) => setReceipt({ ...receipt, notes: event.target.value })} placeholder="Ej. Compra de hoy" className="w-full rounded-xl border border-slate-200 px-4 py-2.5 outline-none focus:ring-2 focus:ring-violet-200" /></div><ModalActions onCancel={closeReceipt} label={receiptMode === 'finished' ? 'Guardar producto listo' : 'Guardar ingreso'} /></form></Modal>}
    </div>
  );
}

function CriticalCard({ item, onAdd }: { item: InventoryItem; onAdd: () => void }) {
  const reference = stockReference(item.unit);
  const level = Math.max(0, Math.min(100, (item.available / reference) * 100));
  return <article className="relative overflow-hidden rounded-2xl border border-rose-100 bg-white p-4 shadow-sm"><AlertTriangle className="absolute right-3 top-3 text-rose-400" size={17} /><div className="flex items-center gap-3"><StockRing value={level} danger /><div className="min-w-0"><p className="truncate font-bold text-slate-900">{item.name}</p><p className="mt-1 text-sm font-medium text-rose-600">{formatQuantity(item.available)} {item.unit} disponible</p><button onClick={onAdd} className="mt-2 text-xs font-bold text-violet-700 hover:text-violet-900">+ Registrar ingreso</button></div></div></article>;
}

function InventoryCard({ item, canIssueStock, canReceiveStock, onAdd, onAdjust }: { item: InventoryItem; canIssueStock: boolean; canReceiveStock: boolean; onAdd: () => void; onAdjust: () => void }) {
  const reference = stockReference(item.unit);
  const level = Math.max(0, Math.min(100, (item.available / reference) * 100));
  const isCritical = level <= 20;
  const initials = item.name.split(' ').filter(Boolean).slice(0, 2).map((word) => word[0]).join('').toUpperCase();
  return <article className="overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><div className="relative h-40 overflow-hidden bg-gradient-to-br from-violet-100 via-rose-50 to-amber-50"><div className="absolute left-3 top-3 z-10 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-violet-700 shadow-sm backdrop-blur">{item.category}</div><div className="flex h-full items-center justify-center text-4xl font-bold text-violet-300">{initials || <ImageOff size={34} />}</div>{item.imageUrl && <img src={item.imageUrl} alt={`Foto de ${item.name}`} className="absolute inset-0 h-full w-full object-cover" onError={(event) => { event.currentTarget.style.display = 'none'; }} />}</div><div className="p-4"><div className="flex items-start justify-between gap-3"><div className="min-w-0"><h3 className="truncate font-bold text-slate-950">{item.name}</h3><p className="mt-1 text-xs text-slate-500">{item.sku || item.unitName}</p></div><p className="shrink-0 text-sm font-bold text-slate-700">{currency(item.averageCost)}<span className="font-medium text-slate-400">/{item.unit}</span></p></div><div className="mt-4"><div className="mb-1.5 flex items-center justify-between text-sm"><span className="font-semibold text-slate-600">Nivel de stock</span><span className={`font-bold ${isCritical ? 'text-rose-600' : 'text-emerald-600'}`}>{level.toFixed(0)}%</span></div><div className="h-2.5 overflow-hidden rounded-full bg-slate-100"><div className={`h-full rounded-full transition-all ${isCritical ? 'bg-rose-500' : level <= 50 ? 'bg-amber-400' : 'bg-emerald-500'}`} style={{ width: `${level}%` }} /></div><div className="mt-2 flex justify-between text-sm"><span className="text-slate-500">{formatQuantity(item.available)} {item.unit} en bodega</span>{item.reserved > 0 && <span className="text-amber-600">{formatQuantity(item.reserved)} reservado</span>}</div></div><div className="mt-4 grid grid-cols-2 gap-2">{canIssueStock ? <button onClick={onAdjust} className="inline-flex items-center justify-center gap-1 rounded-xl bg-slate-100 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-200"><Edit2 size={15} />Ajustar</button> : <span className="rounded-xl bg-slate-50 px-3 py-2.5 text-center text-sm font-medium text-slate-400">Solo consulta</span>}{canReceiveStock ? <button onClick={onAdd} className="rounded-xl bg-violet-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-700">+ Añadir</button> : <span className="rounded-xl bg-slate-50 px-3 py-2.5 text-center text-sm font-medium text-slate-400">Sin permiso</span>}</div></div></article>;
}

function StockRing({ value, danger = false }: { value: number; danger?: boolean }) {
  const color = danger ? '#e11d48' : '#16a34a';
  return <div className="grid h-16 w-16 shrink-0 place-items-center rounded-full" style={{ background: `conic-gradient(${color} ${value}%, #fee2e2 ${value}% 100%)` }}><div className="grid h-12 w-12 place-items-center rounded-full bg-white text-sm font-extrabold" style={{ color }}>{value.toFixed(0)}%</div></div>;
}

function Modal({ title, subtitle, onClose, children }: { title: string; subtitle?: string; onClose: () => void; children: React.ReactNode }) {
  return <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"><div className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white shadow-2xl"><div className="flex items-start justify-between border-b border-slate-100 p-6"><div><h2 className="text-xl font-bold text-slate-950">{title}</h2>{subtitle && <p className="mt-1 text-sm text-slate-500">{subtitle}</p>}</div><button type="button" onClick={onClose} className="rounded-full p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar"><X size={20} /></button></div><div className="p-6">{children}</div></div></div>;
}

function ModalActions({ onCancel, label }: { onCancel: () => void; label: string }) {
  return <div className="flex justify-end gap-3 border-t border-slate-100 pt-5"><button type="button" onClick={onCancel} className="px-4 py-2 font-medium text-slate-600">Cancelar</button><button type="submit" className="rounded-xl bg-violet-600 px-5 py-2.5 font-semibold text-white transition hover:bg-violet-700">{label}</button></div>;
}