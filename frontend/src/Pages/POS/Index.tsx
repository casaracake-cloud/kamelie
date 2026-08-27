import { Head, Link, usePage } from '@inertiajs/react';
import { ShoppingCart, LogOut, Search, Plus, Minus, X, Check, DollarSign, Wallet, Store, Bike, Smartphone, MonitorSmartphone, QrCode, CreditCard, Banknote, ReceiptText, History, UserRound, ClipboardList, PackagePlus, ChevronDown, BadgePlus, Gift } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';
import HistoryModal from './components/HistoryModal';
import BakeModal from './components/BakeModal';
import CakeSliceModal from './components/CakeSliceModal';

export default function PosTerminal() {
    const { auth } = usePage<{
        auth?: {
            user?: { id?: string; name?: string; role?: string };
            permissions?: string[];
        };
    }>().props;
    const staffName = auth?.user?.name || 'Usuario';
    const staffRole = auth?.user?.role || 'Personal';
    const staffInitials = staffName
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();
    const permissions = new Set(auth?.permissions ?? []);
    const canQuickBake = permissions.has('production.orders_manage') || permissions.has('pos.bake');

    type PosProduct = { product_id: string; variant_id: string; name: string; price: number; sku: string; available_stock: number | string | null; sales_fulfillment?: 'stocked' | 'made_to_order' };
    type PosCustomer = {
        id: string;
        name: string;
        code: string;
        phone?: string | null;
        email?: string | null;
        loyalty_account?: { points_balance: number | string; tier: string } | null;
    };
    const [products, setProducts] = useState<PosProduct[]>([]);
    const [cart, setCart] = useState<any[]>([]);
    const [searchQuery, setSearchQuery] = useState('');
    const [activeSession, setActiveSession] = useState<any>(null);
    const [isCheckingSession, setIsCheckingSession] = useState(true);
    
    // Modals
    const [showOpenSessionModal, setShowOpenSessionModal] = useState(false);
    const [showCheckoutModal, setShowCheckoutModal] = useState(false);
    const [showCloseSessionModal, setShowCloseSessionModal] = useState(false);
    const [showExpenseModal, setShowExpenseModal] = useState(false);
    const [showHistoryModal, setShowHistoryModal] = useState(false);
    const [showSuccessModal, setShowSuccessModal] = useState(false);
    const [showBakeModal, setShowBakeModal] = useState(false);
    const [showCakeSliceModal, setShowCakeSliceModal] = useState(false);
    const [showWebOrdersModal, setShowWebOrdersModal] = useState(false);
    const [showStaffMenu, setShowStaffMenu] = useState(false);
    const [showExtraItemModal, setShowExtraItemModal] = useState(false);
    const [successTicketData, setSuccessTicketData] = useState<any>(null);
    const [editingTicket, setEditingTicket] = useState<any>(null);
    const [webOrders, setWebOrders] = useState<any[]>([]);
    
    const [openingBalance, setOpeningBalance] = useState('');
    const [expenseReason, setExpenseReason] = useState('');
    const [expenseAmount, setExpenseAmount] = useState('');
    const [totalExpenses, setTotalExpenses] = useState(0);
    const [countedCash, setCountedCash] = useState('');
    const [closingNotes, setClosingNotes] = useState('');
    const [isClosingSession, setIsClosingSession] = useState(false);
    const [extraItemName, setExtraItemName] = useState('');
    const [extraItemPrice, setExtraItemPrice] = useState('');
    const [extraItemQuantity, setExtraItemQuantity] = useState('1');
    
    // Checkout State
    const [salesChannel, setSalesChannel] = useState('Store');
    const [advertisingSource, setAdvertisingSource] = useState('Ninguna');
    const [paymentMethod, setPaymentMethod] = useState('Cash');
    const [isSubmittingCheckout, setIsSubmittingCheckout] = useState(false);
    const [cashReceived, setCashReceived] = useState('');
    const [mixedCashAmount, setMixedCashAmount] = useState('');
    const [mixedQrAmount, setMixedQrAmount] = useState('');

    // Loyalty Points
    const [customerSearch, setCustomerSearch] = useState('');
    const [customerMatches, setCustomerMatches] = useState<PosCustomer[]>([]);
    const [selectedCustomer, setSelectedCustomer] = useState<PosCustomer | null>(null);
    const [isSearchingCustomer, setIsSearchingCustomer] = useState(false);
    const [accumulatePoints, setAccumulatePoints] = useState(true);

    const dummyUserId = 'f6de4d47-6aaf-4d42-97b7-93f3d8613207'; 
    const dummyCompanyId = '0190a6e7-8b5e-7bbd-9cf3-8f6b0b2e8a10';
    const dummyBranchId = '0190a6e7-8b5e-7bbd-9cf3-8f6b0b2e8a10';
    const dummyCashRegisterId = '0190a6e7-8b5e-7bbd-9cf3-8f6b0b2e8a10';

    useEffect(() => {
        checkSession();
        fetchProducts();
        fetchWebOrders();
        const poll = window.setInterval(fetchWebOrders, 30000);
        return () => window.clearInterval(poll);
    }, []);

    useEffect(() => {
        const timer = setTimeout(() => {
            if (selectedCustomer && customerSearch === selectedCustomer.name) {
                return;
            }

            if (customerSearch.trim().length >= 2) {
                searchCustomer(customerSearch);
            } else {
                setCustomerMatches([]);
            }
        }, 350);
        return () => clearTimeout(timer);
    }, [customerSearch, selectedCustomer]);

    const searchCustomer = async (query: string) => {
        setIsSearchingCustomer(true);
        try {
            const res = await axios.get('/api/pos/customers/search', { params: { q: query } });
            setCustomerMatches(Array.isArray(res.data) ? res.data : []);
        } catch (error) {
            console.error('Error searching customer:', error);
            setCustomerMatches([]);
        } finally {
            setIsSearchingCustomer(false);
        }
    };

    const selectCustomer = (customer: PosCustomer) => {
        setSelectedCustomer(customer);
        setCustomerSearch(customer.name);
        setCustomerMatches([]);
    };

    const clearCustomer = () => {
        setSelectedCustomer(null);
        setCustomerSearch('');
        setCustomerMatches([]);
        setAccumulatePoints(true);
    };

    const checkSession = async () => {
        try {
            const res = await axios.get('/api/v1/cash/sessions');
            const sessions = res.data.data;
            const openSession = sessions.find((s: any) => s.status === 'Open');
            
            if (openSession) {
                setActiveSession(openSession);
            } else {
                setShowOpenSessionModal(true);
            }
        } catch (error) {
            console.error('Error fetching sessions', error);
            setShowOpenSessionModal(true);
        } finally {
            setIsCheckingSession(false);
        }
    };

    const dummyProductsList = [
        { product_id: 'prod-1', variant_id: 'var-1', name: 'Pan Marraqueta', price: 0.50, sku: 'MARR' },
        { product_id: 'prod-2', variant_id: 'var-2', name: 'Empanada de Queso', price: 5.00, sku: 'EMP-Q' },
        { product_id: 'prod-3', variant_id: 'var-3', name: 'Torta de Chocolate', price: 12.00, sku: 'TORT-CHOC' },
        { product_id: 'prod-4', variant_id: 'var-4', name: 'Café Americano', price: 8.00, sku: 'CAF-AMER' }
    ];

    const fetchProducts = async () => {
        try {
            const res = await axios.get('/api/pos/products');
            setProducts(res.data || []);
        } catch (error) {
            console.error('Error fetching products', error);
        }
    };

    const fetchWebOrders = async () => {
        try {
            const response = await axios.get('/api/pos/web-orders');
            setWebOrders(response.data.orders || []);
        } catch (error) {
            console.error('Error fetching web orders', error);
        }
    };

    const handleOpenSession = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            const res = await axios.post('/api/v1/cash/sessions', {
                company_id: dummyCompanyId,
                branch_id: dummyBranchId,
                cash_register_id: dummyCashRegisterId,
                opened_by: dummyUserId,
                opening_balance: parseFloat(openingBalance)
            });
            setActiveSession({
                id: res.data.id,
                status: 'Open',
                opening_balance: openingBalance,
                closing_balance: openingBalance,
            });
            setShowOpenSessionModal(false);
        } catch (error) {
            console.error('Error opening session', error);
            alert('Error al abrir caja');
        }
    };

    const expectedCash = Number(activeSession?.expected_balance ?? activeSession?.closing_balance ?? 0);

    const openCloseSessionModal = () => {
        setCountedCash(expectedCash.toFixed(2));
        setClosingNotes('');
        setShowCloseSessionModal(true);
    };

    const handleCloseSession = async () => {
        const amount = Number(countedCash);
        if (!Number.isFinite(amount) || amount < 0) {
            alert('Ingresa el efectivo físico contado para cerrar la caja.');
            return;
        }

        setIsClosingSession(true);
        try {
            await axios.post(`/api/v1/cash/sessions/${activeSession.id}/count`, {
                counted_amount: amount,
                observations: closingNotes || null,
                created_by: auth?.user?.id || dummyUserId,
            });
            await axios.post(`/api/v1/cash/sessions/${activeSession.id}/close`);
            alert('Caja cerrada con éxito.');
            setActiveSession(null);
            setShowCloseSessionModal(false);
            setShowOpenSessionModal(true);
            setTotalExpenses(0);
        } catch (error) {
            console.error('Error closing session', error);
            const apiMessage = axios.isAxiosError(error) ? error.response?.data?.message : null;
            alert(apiMessage || 'No se pudo cerrar la caja. Inténtalo nuevamente.');
        } finally {
            setIsClosingSession(false);
        }
    };
    const handleRegisterExpense = () => {
        if (!expenseReason || !expenseAmount) return;
        setTotalExpenses(prev => prev + parseFloat(expenseAmount));
        alert(`Gasto registrado: ${expenseReason} por Bs. ${expenseAmount}`);
        setExpenseReason('');
        setExpenseAmount('');
        setShowExpenseModal(false);
    };

    const downloadPDF = () => {
        // Simulador de descarga PDF
        const link = document.createElement('a');
        link.href = 'data:application/pdf;base64,JVBERi0xLjQKJcOkw7zDtsOfCjIgMCBvYmoKPDwvTGVuZ3RoIDMgMCBSL0ZpbHRlci9GbGF0ZURlY29kZT4+CnN0cmVhbQp4nDPQM1Qo5ypUMFAwALJMLU31jBQsTAz1LBSKikpzUvPz0/KLEnNSc1P1Sgoyc0r0jAyNlJwSC/LzUouhMllg2XygHGM9E6BqIAkAkdUVYQplbmRzdHJlYW0KZW5kb2JqCgozIDAgb2JqCjc4CmVuZG9iagoKMSAwIG9iago8PC9UeXBlL1BhZ2UvTWVkaWFCb3ggWzAgMCA1OTUgODQyXQovUGFyZW50IDQgMCBSCi9SZXNvdXJjZXM8PC9Gb250PDwvRjEgNSAwIFI+Pj4+Ci9Db250ZW50cyAyIDAgUgo+PgplbmRvYmoKCjQgMCBvYmoKPDwvVHlwZS9QYWdlcwovQ291bnQgMQovS2lkcyBbMSAwIFJdCj4+CmVuZG9iagoKNSAwIG9iago8PC9UeXBlL0ZvbnQvU3VidHlwZS9UeXBlMQovQmFzZUZvbnQvSGVsdmV0aWNhCj4+CmVuZG9iagoKNiAwIG9iago8PC9UeXBlL0NhdGFsb2cvUGFnZXMgNCAwIFIKPj4KZW5kb2JqCgo3IDAgb2JqCjw8L1Byb2R1Y2VyKGlUZXh0IDUuNS4xKQovQ3JlYXRpb25EYXRlKEQ6MjAyNjA3MjExOTU4MjctMDQnMDAnKQo+PgplbmRvYmoKCnhyZWYKMCA4CjAwMDAwMDAwMDAgNjU1MzUgZiAKMDAwMDAwMDE2NCAwMDAwMCBuIAowMDAwMDAwMDE1IDAwMDAwIG4gCjAwMDAwMDAxNDUgMDAwMDAgbiAKMDAwMDAwMDI1OCAwMDAwMCBuIAowMDAwMDAwMzE2IDAwMDAwIG4gCjAwMDAwMDA0MDUgMDAwMDAgbiAKMDAwMDAwMDQ1NSAwMDAwMCBuIAp0cmFpbGVyCjw8L1NpemUgOAovUm9vdCA2IDAgUgovSW5mbyA3IDAgUgo+PgpzdGFydHhyZWYKNTQ2CiUlRU9GCg==';
        link.download = `cierre-caja-${new Date().getTime()}.pdf`;
        link.click();
        alert('El PDF del cierre de caja ha sido descargado correctamente.');
    };

    const addToCart = (product: any) => {
        const madeToOrder = product.sales_fulfillment === 'made_to_order';
        const availableStock = Number(product.available_stock || 0);
        setCart(prev => {
            const existing = prev.find(item => item.product_id === product.product_id);
            if (existing) {
                if (!madeToOrder && existing.quantity >= availableStock) {
                    alert(`Solo quedan ${availableStock} unidades disponibles de ${product.name}.`);
                    return prev;
                }
                return prev.map(item => item.product_id === product.product_id ? { ...item, quantity: item.quantity + 1 } : item);
            }
            if (!madeToOrder && availableStock <= 0) {
                alert(`${product.name} no tiene stock disponible.`);
                return prev;
            }
            return [...prev, { ...product, quantity: 1 }];
        });
    };

    const addExtraToCart = () => {
        const name = extraItemName.trim();
        const price = Number(extraItemPrice);
        const quantity = Number(extraItemQuantity);
        if (!name) {
            alert('Escribe el nombre de la venta extra.');
            return;
        }
        if (!Number.isFinite(price) || price <= 0) {
            alert('Ingresa un precio mayor a cero.');
            return;
        }
        if (!Number.isInteger(quantity) || quantity < 1) {
            alert('La cantidad debe ser al menos 1.');
            return;
        }
        setCart(prev => [...prev, {
            cart_item_id: 'extra-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8),
            product_id: null,
            name,
            price,
            quantity,
            is_extra: true,
            sales_fulfillment: 'extra',
        }]);
        setExtraItemName('');
        setExtraItemPrice('');
        setExtraItemQuantity('1');
        setShowExtraItemModal(false);
    };

    const updateQuantity = (cartItemId: string, delta: number) => {
        setCart(prev => prev.map(item => {
            if ((item.cart_item_id ?? item.product_id) === cartItemId) {
                const newQty = item.quantity + delta;
                const madeToOrder = item.sales_fulfillment === 'made_to_order';
                if (!item.is_extra && !madeToOrder && delta > 0 && newQty > Number(item.available_stock || 0)) {
                    alert(`Solo quedan ${item.available_stock} unidades disponibles de ${item.name}.`);
                    return item;
                }
                return newQty > 0 ? { ...item, quantity: newQty } : item;
            }
            return item;
        }).filter(item => item.quantity > 0));
    };
    const removeFromCart = (cartItemId: string) => {
        setCart(prev => prev.filter(item => (item.cart_item_id ?? item.product_id) !== cartItemId));
    };

    const cartTotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const cashReceivedAmount = Number.parseFloat(cashReceived);
    const hasValidCashReceived = cashReceived.trim() !== '' && Number.isFinite(cashReceivedAmount) && cashReceivedAmount >= 0;
    const cashChange = hasValidCashReceived ? Math.max(0, cashReceivedAmount - cartTotal) : 0;
    const cashPaymentIncomplete = paymentMethod === 'Cash' && (!hasValidCashReceived || cashReceivedAmount + 0.001 < cartTotal);
    const showCashPaymentError = paymentMethod === 'Cash'
        && cashReceived.trim() !== ''
        && (!hasValidCashReceived || cashReceivedAmount + 0.001 < cartTotal);
    const suggestedBills = [10, 20, 50, 100, 200]
        .filter(amount => amount >= cartTotal && Math.abs(amount - cartTotal) > 0.001);

    const submitCheckout = async () => {
        if (!activeSession || isSubmittingCheckout) return;
        if (cashPaymentIncomplete) {
            alert('El efectivo recibido debe ser igual o mayor al total de la venta.');
            return;
        }
        setIsSubmittingCheckout(true);
        try {
            const payload = {
                session_id: activeSession.id,
                sales_channel: salesChannel,
                advertising_source: advertisingSource,
                payment_method: paymentMethod,
                cash_received: paymentMethod === 'Cash' ? cashReceivedAmount : null,
                mixed_cash_amount: mixedCashAmount ? parseFloat(mixedCashAmount) : 0,
                mixed_qr_amount: mixedQrAmount ? parseFloat(mixedQrAmount) : 0,
                customer_id: selectedCustomer?.id ?? null,
                customer_phone: selectedCustomer?.phone ?? '',
                accumulate_points: Boolean(selectedCustomer) && accumulatePoints,
                lines: cart.map(item => ({
                    product_id: item.product_id,
                    quantity: item.quantity,
                    is_extra: Boolean(item.is_extra),
                    name: item.is_extra ? item.name : undefined,
                    unit_price: item.is_extra ? item.price : undefined,
                }))
            };

            let res;
            if (editingTicket) {
                res = await axios.post(`/api/pos/tickets/${editingTicket.id}/add-items`, payload);
            } else {
                res = await axios.post('/api/pos/tickets', payload);
            }
            
            setSuccessTicketData({
                message: editingTicket ? 'Ítems agregados con éxito' : '¡Venta realizada con éxito!',
                ticket_id: res.data.ticket_id,
                total: cartTotal,
                payment_method: paymentMethod,
                cash_received: paymentMethod === 'Cash' ? Number(res.data.cash_received ?? cashReceivedAmount) : null,
                change_due: paymentMethod === 'Cash' ? Number(res.data.change_due ?? cashChange) : 0,
                editing: !!editingTicket
            });
            setShowSuccessModal(true);
            setCart([]);
            setShowCheckoutModal(false);
            setEditingTicket(null);
            await checkSession();
            
            // Reset modal state
            setSalesChannel('Store');
            setPaymentMethod('Cash');
            setAdvertisingSource('Ninguna');
            setCashReceived('');
            setMixedCashAmount('');
            setMixedQrAmount('');
            clearCustomer();
            await fetchProducts();
        } catch (error) {
            console.error('Checkout error:', error);
            const apiMessage = axios.isAxiosError(error) ? error.response?.data?.message : null;
            alert(apiMessage && apiMessage !== 'Server Error'
                ? apiMessage
                : 'No se pudo cobrar. Verifica que el producto tenga stock disponible e inténtalo otra vez.');
        } finally {
            setIsSubmittingCheckout(false);
        }
    };

    const filteredProducts = products.filter((p: any) => p.name.toLowerCase().includes(searchQuery.toLowerCase()));

    if (isCheckingSession) {
        return <div className="min-h-screen flex items-center justify-center bg-gray-100">Cargando...</div>;
    }

    return (
        <div className="flex min-h-screen flex-col bg-gray-100 lg:h-screen lg:min-h-0 lg:overflow-hidden">
            <Head title="Caja - Punto de Venta" />

            {/* Header POS */}
            <header className="relative z-50 flex flex-wrap items-center gap-3 bg-white px-3 py-3 shadow-sm sm:px-6 sm:py-4 lg:flex-nowrap lg:justify-between">
                <div className="flex min-w-0 flex-1 items-center gap-2 sm:gap-4">
                    <Link href="/pos" className="text-gray-500 hover:text-gray-800 transition-colors" aria-label="Inicio del punto de venta">
                        <LogOut size={22} />
                    </Link>
                    <h1 className="text-base font-bold tracking-tight text-gray-900 sm:text-xl">Kamelie POS</h1>
                    
                    {/* Indicador de Pedidos Web */}
                    <button onClick={() => { fetchWebOrders(); setShowWebOrdersModal(true); }} className={`ml-auto flex items-center gap-1 rounded-full border px-2 py-1.5 text-xs font-bold shadow-sm transition-colors sm:ml-4 sm:gap-2 sm:px-3 sm:text-sm ${webOrders.length > 0 ? 'animate-pulse border-orange-200 bg-orange-100 text-orange-700 hover:bg-orange-200' : 'border-gray-200 bg-gray-100 text-gray-600 hover:bg-gray-200'}`}>
                        <MonitorSmartphone size={15} />
                        <span className="sm:hidden">{webOrders.length} pedidos</span>
                        <span className="hidden sm:inline">{webOrders.length} Pedidos Web Pendientes</span>
                    </button>
                </div>
                
                <div className="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-end sm:gap-4">
                    {activeSession ? (
                        <div className="flex shrink-0 items-center gap-2 rounded-xl border border-green-100 bg-green-50 px-2 py-2 sm:gap-4 sm:px-4">
                            <span className="flex items-center gap-1 text-xs font-medium text-green-700 sm:gap-2 sm:text-sm">
                                <span className="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                                Caja Abierta
                            </span>
                            <button 
                                onClick={() => setShowExpenseModal(true)}
                                className="hidden text-xs font-bold uppercase tracking-wider text-orange-600 transition-colors hover:text-orange-800 sm:ml-2 sm:flex sm:items-center sm:gap-1"
                            >
                                <Minus size={14} />
                                Gasto
                            </button>
                            {canQuickBake && (
                                <button 
                                    onClick={() => setShowBakeModal(true)}
                                    className="flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-amber-600 transition-colors hover:text-amber-800 sm:ml-4"
                                >
                                    <Plus size={14} />
                                    Hornear
                                </button>
                            )}
                            {permissions.has('pos.sell') && (
                                <button onClick={() => setShowCakeSliceModal(true)} className="flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-violet-600 transition-colors hover:text-violet-800 sm:ml-2">
                                    <PackagePlus size={14} />
                                    Cortar torta
                                </button>
                            )}                            <button 
                                onClick={() => setShowHistoryModal(true)}
                                className="hidden text-xs font-bold uppercase tracking-wider text-blue-600 transition-colors hover:text-blue-800 sm:ml-4 sm:flex sm:items-center sm:gap-1"
                            >
                                <History size={14} />
                                Historial
                            </button>
                            <button 
                                onClick={openCloseSessionModal}
                                className="hidden text-xs font-bold uppercase tracking-wider text-red-600 transition-colors hover:text-red-800 sm:ml-4 sm:flex sm:items-center sm:gap-1"
                            >
                                <ReceiptText size={14} />
                                Cerrar Caja
                            </button>
                        </div>
                    ) : (
                        <div className="flex items-center gap-2 text-sm font-medium text-red-600">
                            <span className="w-2 h-2 rounded-full bg-red-500"></span>
                            Caja Cerrada
                        </div>
                    )}
                    <div className="relative z-[60] ml-auto">
                        <button
                            type="button"
                            onClick={() => setShowStaffMenu((visible) => !visible)}
                            className="flex items-center gap-2 rounded-xl px-2 py-1 text-left transition-colors hover:bg-gray-50 sm:gap-3"
                            aria-expanded={showStaffMenu}
                            aria-haspopup="menu"
                        >
                            <div className="w-10 h-10 rounded-full bg-gradient-to-tr from-violet-500 to-purple-600 flex items-center justify-center text-sm font-bold text-white">
                                {staffInitials || 'U'}
                            </div>
                            <div className="hidden text-sm sm:block">
                                <p className="font-bold leading-none text-gray-900">{staffName}</p>
                                <p className="text-gray-500 text-xs mt-1">{staffRole}</p>
                            </div>
                            <ChevronDown size={16} className="text-gray-400" />
                        </button>

                        {showStaffMenu && (
                            <div className="absolute right-0 top-full z-[70] mt-2 w-72 overflow-hidden rounded-xl border border-gray-200 bg-white py-2 shadow-xl" role="menu">
                                <div className="border-b border-gray-100 px-4 py-3">
                                    <p className="font-semibold text-gray-900">{staffName}</p>
                                    <p className="text-xs text-gray-500">{staffRole}</p>
                                </div>
                                <Link href="/staff/my-profile" className="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-violet-50 hover:text-violet-700" role="menuitem">
                                    <UserRound size={17} />
                                    Mi perfil y asistencia
                                </Link>
                                <Link href="/staff/my-profile#tasks" className="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-violet-50 hover:text-violet-700" role="menuitem">
                                    <ClipboardList size={17} />
                                    Mi checklist
                                </Link>
                                <Link href="/inventory/stock" className="flex items-center gap-3 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-violet-50 hover:text-violet-700" role="menuitem">
                                    <PackagePlus size={17} />
                                    Registrar ingreso de stock
                                </Link>
                                <div className="my-2 border-t border-gray-100" />
                                <Link href="/logout" method="post" as="button" className="flex w-full items-center gap-3 px-4 py-3 text-sm font-medium text-red-600 hover:bg-red-50" role="menuitem">
                                    <LogOut size={17} />
                                    Cerrar sesión
                                </Link>
                            </div>
                        )}
                    </div>
                </div>
            </header>

            {/* Main Content */}
            <main className="flex flex-1 flex-col overflow-visible lg:min-h-0 lg:flex-row lg:overflow-hidden">
                {/* Left Side: Products Grid */}
                <div className="relative flex min-h-[54vh] flex-1 flex-col overflow-hidden bg-gray-50 p-3 pb-28 sm:p-6 lg:min-h-0 lg:pb-6">
                    
                    {/* Banner Edición */}
                    {editingTicket && (
                        <div className="absolute top-0 left-0 right-0 bg-blue-600 text-white text-center py-2 font-bold text-sm shadow-md z-20 flex justify-center items-center gap-4 animate-in slide-in-from-top-full">
                            <span>Agregando productos al Ticket: {editingTicket.ticket_number}</span>
                            <button onClick={() => setEditingTicket(null)} className="bg-white/20 hover:bg-white/30 px-3 py-1 rounded-full text-xs transition-colors">
                                Cancelar Edición
                            </button>
                        </div>
                    )}

                    <div className={`relative mb-4 sm:mb-6 ${editingTicket ? 'mt-8' : ''}`}>
                        <Search className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400" size={20} />
                        <input 
                            type="text" 
                            placeholder="Buscar producto por nombre o código..."
                            value={searchQuery}
                            onChange={e => setSearchQuery(e.target.value)}
                            className="w-full rounded-2xl border-none py-3 pl-12 pr-4 text-base shadow-sm outline-none transition-all focus:ring-4 focus:ring-black/5 sm:py-4 sm:text-lg"
                        />
                    </div>

                    {!editingTicket && (
                        <button
                            type="button"
                            onClick={() => setShowExtraItemModal(true)}
                            className="mb-4 inline-flex items-center gap-2 rounded-xl border border-violet-200 bg-violet-50 px-4 py-2.5 text-sm font-bold text-violet-800 transition-colors hover:bg-violet-100"
                        >
                            <BadgePlus size={18} />
                            Agregar venta extra
                        </button>
                    )}
                    
                    <div className="flex-1 overflow-y-auto pr-2 pb-10">
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-4 2xl:grid-cols-5">
                            {filteredProducts.map((p: any) => {
                                const madeToOrder = p.sales_fulfillment === 'made_to_order';
                                const available = Number(p.available_stock || 0);
                                const canSell = madeToOrder || available > 0;
                                return (
                                    <button key={p.product_id} onClick={() => addToCart(p)} disabled={!canSell} className={`group relative flex aspect-square flex-col overflow-hidden rounded-2xl border p-3 text-left shadow-sm transition-all sm:p-4 ${canSell ? 'border-transparent bg-white hover:border-gray-200 hover:shadow-md' : 'cursor-not-allowed border-red-100 bg-red-50/50 opacity-70'}`}>
                                        <div className="absolute top-0 right-0 p-3 opacity-0 transition-opacity group-hover:opacity-100"><Plus className="h-6 w-6 text-[#1A1A1A]" /></div>
                                        <div className="flex flex-1 items-center justify-center"><div className="flex h-14 w-14 items-center justify-center rounded-full bg-orange-50 sm:h-20 sm:w-20"><span className="text-xl font-black text-orange-200 sm:text-2xl">{p.name.substring(0,2).toUpperCase()}</span></div></div>
                                        <div>
                                            <p className="mb-1 text-xs text-gray-400">{p.sku}</p>
                                            <h3 className="mb-2 line-clamp-2 font-bold leading-tight text-gray-900">{p.name}</h3>
                                            <p className={`mb-1 text-xs font-semibold ${madeToOrder ? 'text-violet-700' : available > 5 ? 'text-emerald-700' : available > 0 ? 'text-amber-700' : 'text-red-600'}`}>{madeToOrder ? 'Se prepara al momento' : available > 0 ? `Disponible: ${available.toFixed(0)} un.` : 'Sin stock'}</p>
                                            <p className="text-base font-black text-[#1A1A1A] sm:text-lg">Bs. {parseFloat(p.price).toFixed(2)}</p>
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                </div>

                {/* Right Side: Cart / Checkout */}
                <div className="z-10 flex min-h-[46vh] w-full flex-col border-t border-gray-100 bg-white shadow-[-10px_0_30px_rgba(0,0,0,0.03)] lg:min-h-0 lg:w-96 lg:border-l lg:border-t-0">
                    <div className="flex items-center gap-3 border-b border-gray-100 bg-gray-50/50 p-4 sm:p-6">
                        <ShoppingCart className="text-[#1A1A1A]" />
                        <h2 className="text-xl font-bold text-gray-900">Ticket Actual</h2>
                        <span className="ml-auto bg-[#1A1A1A] text-white text-xs font-bold px-2 py-1 rounded-full">
                            {cart.length} items
                        </span>
                        {cart.length > 0 && (
                            <button
                                type="button"
                                onClick={() => setShowCheckoutModal(true)}
                                className="rounded-xl bg-[#1A1A1A] px-3 py-2 text-xs font-black text-white shadow-sm transition-colors hover:bg-black"
                            >
                                Cobrar Bs. {cartTotal.toFixed(2)}
                            </button>
                        )}
                    </div>

                    <div className="flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
                        {cart.length === 0 ? (
                            <div className="h-full flex flex-col items-center justify-center text-gray-400">
                                <ShoppingCart size={48} className="mb-4 opacity-20" />
                                <p>El ticket está vacío</p>
                            </div>
                        ) : (
                            cart.map(item => (
                                <div key={item.cart_item_id ?? item.product_id} className="flex gap-4 items-center bg-gray-50 p-3 rounded-2xl border border-gray-100">
                                    <div className="flex-1">
                                        <h4 className="font-bold text-gray-900 text-sm mb-1 line-clamp-1">{item.name}</h4>
                                        <p className="text-gray-500 text-xs font-medium">{item.is_extra ? 'Venta extra · ' : ''}Bs. {parseFloat(item.price).toFixed(2)} c/u</p>
                                    </div>
                                    <div className="flex items-center gap-3 bg-white px-2 py-1 rounded-xl shadow-sm border border-gray-100">
                                        <button onClick={() => updateQuantity(item.cart_item_id ?? item.product_id, -1)} className="p-1 hover:bg-gray-100 rounded-lg text-gray-500">
                                            <Minus size={14} />
                                        </button>
                                        <span className="font-bold w-4 text-center">{item.quantity}</span>
                                        <button onClick={() => updateQuantity(item.cart_item_id ?? item.product_id, 1)} className="p-1 hover:bg-gray-100 rounded-lg text-gray-500">
                                            <Plus size={14} />
                                        </button>
                                    </div>
                                    <div className="font-bold text-right w-16">
                                        Bs. {(item.price * item.quantity).toFixed(2)}
                                    </div>
                                    <button onClick={() => removeFromCart(item.cart_item_id ?? item.product_id)} className="text-gray-300 hover:text-red-500 transition-colors p-1">
                                        <X size={16} />
                                    </button>
                                </div>
                            ))
                        )}
                    </div>

                    <div className="border-t border-gray-100 bg-gray-50 p-4 sm:p-6">
                        <div className="flex justify-between items-center mb-2">
                            <span className="text-gray-500 font-medium">Subtotal</span>
                            <span className="font-bold text-gray-900">Bs. {cartTotal.toFixed(2)}</span>
                        </div>
                        <div className="flex justify-between items-center mb-6 pt-4 border-t border-gray-200">
                            <span className="text-xl font-bold text-gray-900">Total a Pagar</span>
                            <span className="text-3xl font-black text-[#1A1A1A]">Bs. {cartTotal.toFixed(2)}</span>
                        </div>

                        <button 
                            onClick={() => setShowCheckoutModal(true)}
                            disabled={cart.length === 0}
                            className={`w-full py-5 rounded-2xl flex items-center justify-center gap-3 text-lg font-bold transition-all ${
                                cart.length > 0 
                                ? 'bg-[#1A1A1A] text-white hover:bg-black hover:shadow-xl hover:-translate-y-1' 
                                : 'bg-gray-200 text-gray-400 cursor-not-allowed'
                            }`}
                        >
                            <DollarSign />
                            COBRAR AHORA
                        </button>
                    </div>
                </div>
            </main>

            {cart.length > 0 && activeSession && (
                <button
                    type="button"
                    onClick={() => setShowCheckoutModal(true)}
                    className="fixed bottom-4 left-4 right-4 z-[60] flex items-center justify-between rounded-2xl bg-[#1A1A1A] px-5 py-4 text-left text-white shadow-2xl transition-transform hover:bg-black active:scale-[0.98] lg:bottom-6 lg:left-auto lg:right-6 lg:w-96"
                >
                    <span className="flex items-center gap-2 text-sm font-semibold">
                        <ShoppingCart size={19} />
                        {cart.length} {cart.length === 1 ? 'producto' : 'productos'}
                    </span>
                    <span className="text-base font-black">Cobrar Bs. {cartTotal.toFixed(2)}</span>
                </button>
            )}

            {showExtraItemModal && (
                <div className="fixed inset-0 z-[70] flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm">
                    <div className="relative w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl sm:p-8">
                        <button onClick={() => setShowExtraItemModal(false)} className="absolute right-5 top-5 text-gray-400 hover:text-gray-900" aria-label="Cerrar">
                            <X size={22} />
                        </button>
                        <div className="mb-6 flex items-center gap-3">
                            <span className="flex h-11 w-11 items-center justify-center rounded-2xl bg-violet-100 text-violet-700"><BadgePlus size={23} /></span>
                            <div>
                                <h2 className="text-xl font-black text-gray-900">Producto manual</h2>
                                <p className="text-sm text-gray-500">Agrega cualquier producto que no esté en el catálogo o sin stock.</p>
                            </div>
                        </div>
                        <div className="space-y-4">
                            <label className="block text-sm font-bold text-gray-700">Descripción del producto
                                <input value={extraItemName} onChange={e => setExtraItemName(e.target.value)} placeholder="Ej. Torta personalizada, Velas, Jugo" autoFocus className="mt-1.5 w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-100" />
                            </label>
                            <div className="grid grid-cols-2 gap-3">
                                <label className="block text-sm font-bold text-gray-700">Precio (Bs.)
                                    <input type="number" min="0.01" step="0.01" value={extraItemPrice} onChange={e => setExtraItemPrice(e.target.value)} placeholder="Ej. 50.00" className="mt-1.5 w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-100" />
                                </label>
                                <label className="block text-sm font-bold text-gray-700">Cantidad
                                    <input type="number" min="1" step="1" value={extraItemQuantity} onChange={e => setExtraItemQuantity(e.target.value)} className="mt-1.5 w-full rounded-xl border border-gray-200 px-4 py-3 outline-none focus:border-violet-500 focus:ring-4 focus:ring-violet-100" />
                                </label>
                            </div>
                            {extraItemName && extraItemPrice && Number(extraItemPrice) > 0 && (
                                <div className="rounded-xl bg-violet-50 border border-violet-200 px-4 py-3 flex justify-between items-center">
                                    <span className="text-sm font-bold text-violet-700">{extraItemName} x{extraItemQuantity}</span>
                                    <span className="text-lg font-black text-violet-900">Bs. {(Number(extraItemPrice) * Number(extraItemQuantity || 1)).toFixed(2)}</span>
                                </div>
                            )}
                        </div>
                        <div className="mt-7 flex justify-end gap-3">
                            <button onClick={() => setShowExtraItemModal(false)} className="rounded-xl px-4 py-3 font-bold text-gray-600 hover:bg-gray-100">Cancelar</button>
                            <button onClick={addExtraToCart} className="rounded-xl bg-violet-600 px-5 py-3 font-bold text-white shadow-lg shadow-violet-200 hover:bg-violet-700">Añadir al ticket</button>
                        </div>
                    </div>
                </div>
            )}

            {/* Advanced Checkout Modal */}
            {showCheckoutModal && (
                <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl p-8 max-w-2xl w-full shadow-2xl relative overflow-hidden flex flex-col max-h-[90vh] overflow-y-auto">
                        <button onClick={() => setShowCheckoutModal(false)} className="absolute top-6 right-6 text-gray-400 hover:text-gray-900">
                            <X size={24} />
                        </button>
                        
                        <h2 className="text-3xl font-black text-gray-900 mb-6">Detalles de la Venta</h2>
                        
                        {/* 0. Cliente y Puntos (Fidelización) */}
                        <div className="mb-6 bg-purple-50 p-4 rounded-xl border border-purple-100">
                            <h3 className="text-sm font-bold text-purple-900 uppercase tracking-wider mb-3 flex items-center gap-2">
                                <Gift size={18} aria-hidden="true" />
                                Fidelización y Puntos Kamelie
                            </h3>
                            <div className="flex flex-col gap-3">
                                <div className="relative">
                                    <label htmlFor="pos-customer-search" className="block text-xs font-bold text-purple-700 mb-1">Buscar cliente para puntos (opcional)</label>
                                    <div className="relative">
                                        <Search size={16} className="absolute left-3 top-1/2 -translate-y-1/2 text-purple-400" />
                                        <input
                                            id="pos-customer-search"
                                            type="text"
                                            value={customerSearch}
                                            onChange={e => {
                                                setCustomerSearch(e.target.value);
                                                setSelectedCustomer(null);
                                            }}
                                            placeholder="Nombre, correo, teléfono, CI o código"
                                            autoComplete="off"
                                            className="w-full py-2 pl-9 pr-10 rounded-lg border-purple-200 focus:ring-purple-500"
                                        />
                                        {selectedCustomer && (
                                            <button type="button" onClick={clearCustomer} aria-label="Quitar cliente" className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-purple-500 hover:bg-purple-100">
                                                <X size={16} />
                                            </button>
                                        )}
                                    </div>
                                    {isSearchingCustomer && <p className="text-xs text-purple-600 mt-1">Buscando clientes...</p>}
                                    {!isSearchingCustomer && customerSearch.trim().length >= 2 && !selectedCustomer && customerMatches.length === 0 && (
                                        <p className="text-xs text-gray-500 mt-1">No encontramos un cliente registrado.</p>
                                    )}
                                    {!selectedCustomer && customerMatches.length > 0 && (
                                        <div className="absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-purple-200 bg-white shadow-lg">
                                            {customerMatches.map(customer => (
                                                <button key={customer.id} type="button" onClick={() => selectCustomer(customer)} className="w-full border-b border-purple-50 px-3 py-2 text-left last:border-0 hover:bg-purple-50">
                                                    <p className="text-sm font-bold text-gray-900">{customer.name}</p>
                                                    <p className="text-xs text-gray-500">{customer.email || customer.phone || customer.code}</p>
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                    {selectedCustomer && !isSearchingCustomer && (
                                        <div className="mt-2 flex items-center justify-between gap-3 rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-1 font-bold text-green-700"><Check size={14}/> {selectedCustomer.name}</p>
                                                <p className="truncate text-xs text-green-700/80">{selectedCustomer.email || selectedCustomer.phone || selectedCustomer.code}</p>
                                            </div>
                                            {selectedCustomer.loyalty_account && <span className="shrink-0 font-bold text-amber-700">{Number(selectedCustomer.loyalty_account.points_balance).toFixed(0)} pts</span>}
                                        </div>
                                    )}
                                </div>
                                {selectedCustomer && (
                                    <div className="flex gap-4 mt-2">
                                        <label className="flex items-center gap-2 cursor-pointer bg-white px-3 py-2 rounded-lg border border-purple-200 flex-1 hover:bg-purple-100 transition-colors">
                                            <input type="checkbox" checked={accumulatePoints} onChange={e => setAccumulatePoints(e.target.checked)} className="rounded text-purple-600 focus:ring-purple-500 w-5 h-5" />
                                            <span className="font-bold text-purple-900 text-sm">Acumular Puntos</span>
                                        </label>
                                    </div>
                                )}
                            </div>
                        </div>

                        {/* 1. Canal de Venta */}
                        <div className="mb-6">
                            <h3 className="text-sm font-bold text-gray-400 uppercase tracking-wider mb-3">1. Canal de Venta</h3>
                            <div className="grid grid-cols-3 gap-3">
                                <button onClick={() => setSalesChannel('Store')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${salesChannel === 'Store' ? 'border-[#1A1A1A] bg-gray-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <Store size={24} className={salesChannel === 'Store' ? 'text-[#1A1A1A]' : 'text-gray-400'} />
                                    <span className={`font-bold ${salesChannel === 'Store' ? 'text-[#1A1A1A]' : 'text-gray-500'}`}>Tienda</span>
                                </button>
                                <button onClick={() => setSalesChannel('PedidosYa')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${salesChannel === 'PedidosYa' ? 'border-red-500 bg-red-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <Bike size={24} className={salesChannel === 'PedidosYa' ? 'text-red-500' : 'text-gray-400'} />
                                    <span className={`font-bold ${salesChannel === 'PedidosYa' ? 'text-red-600' : 'text-gray-500'}`}>PedidosYa</span>
                                </button>
                                <button onClick={() => setSalesChannel('Yango')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${salesChannel === 'Yango' ? 'border-yellow-500 bg-yellow-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <Smartphone size={24} className={salesChannel === 'Yango' ? 'text-yellow-500' : 'text-gray-400'} />
                                    <span className={`font-bold ${salesChannel === 'Yango' ? 'text-yellow-600' : 'text-gray-500'}`}>Yango</span>
                                </button>
                            </div>
                        </div>

                        {/* 2. Publicidad (Solo Tienda) */}
                        {salesChannel === 'Store' && (
                            <div className="mb-6">
                                <h3 className="text-sm font-bold text-gray-400 uppercase tracking-wider mb-3">2. ¿Cómo nos conoció? (Opcional)</h3>
                                <div className="grid grid-cols-4 gap-2">
                                    {[
                                        { value: 'Ninguna', label: 'Ninguna' },
                                        { value: 'Facebook', label: 'Facebook' },
                                        { value: 'TikTok', label: 'TikTok' },
                                        { value: 'Recomendacion', label: 'Recomendación' },
                                    ].map(source => (
                                        <button key={source.value} onClick={() => setAdvertisingSource(source.value)} className={`p-2 rounded-lg border-2 text-sm font-medium transition-all ${advertisingSource === source.value ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-gray-100 text-gray-500 hover:bg-gray-50'}`}>
                                            {source.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* 3. Método de Pago */}
                        <div className="mb-6">
                            <h3 className="text-sm font-bold text-gray-400 uppercase tracking-wider mb-3">3. Método de Pago</h3>
                            <div className="grid grid-cols-4 gap-3">
                                <button onClick={() => setPaymentMethod('Cash')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${paymentMethod === 'Cash' ? 'border-green-500 bg-green-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <Banknote size={24} className={paymentMethod === 'Cash' ? 'text-green-600' : 'text-gray-400'} />
                                    <span className={`font-bold ${paymentMethod === 'Cash' ? 'text-green-700' : 'text-gray-500'}`}>Efectivo</span>
                                </button>
                                <button onClick={() => setPaymentMethod('QR')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${paymentMethod === 'QR' ? 'border-blue-500 bg-blue-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <QrCode size={24} className={paymentMethod === 'QR' ? 'text-blue-600' : 'text-gray-400'} />
                                    <span className={`font-bold ${paymentMethod === 'QR' ? 'text-blue-700' : 'text-gray-500'}`}>QR</span>
                                </button>
                                <button onClick={() => setPaymentMethod('Card')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${paymentMethod === 'Card' ? 'border-purple-500 bg-purple-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <CreditCard size={24} className={paymentMethod === 'Card' ? 'text-purple-600' : 'text-gray-400'} />
                                    <span className={`font-bold ${paymentMethod === 'Card' ? 'text-purple-700' : 'text-gray-500'}`}>Tarjeta</span>
                                </button>
                                <button onClick={() => setPaymentMethod('Mixed')} className={`p-4 rounded-xl border-2 flex flex-col items-center gap-2 transition-all ${paymentMethod === 'Mixed' ? 'border-orange-500 bg-orange-50' : 'border-gray-100 hover:border-gray-200'}`}>
                                    <div className="flex gap-1"><Banknote size={16} className={paymentMethod === 'Mixed' ? 'text-orange-600' : 'text-gray-400'}/><QrCode size={16} className={paymentMethod === 'Mixed' ? 'text-orange-600' : 'text-gray-400'}/></div>
                                    <span className={`font-bold ${paymentMethod === 'Mixed' ? 'text-orange-700' : 'text-gray-500'}`}>Mixto</span>
                                </button>
                            </div>
                        </div>

                        {paymentMethod === 'Cash' && (
                            <div className="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4">
                                <div className="mb-3 flex items-center justify-between gap-3">
                                    <div>
                                        <h4 className="font-bold text-green-950">Cobro en efectivo</h4>
                                        <p className="text-sm text-green-800">Indica con cuánto paga el cliente.</p>
                                    </div>
                                    <span className="rounded-lg bg-white px-3 py-1.5 text-sm font-bold text-green-800 shadow-sm">
                                        Total Bs. {cartTotal.toFixed(2)}
                                    </span>
                                </div>

                                <label htmlFor="cash-received" className="block text-sm font-bold text-green-900">
                                    Efectivo recibido (Bs.)
                                </label>
                                <div className="relative mt-1.5">
                                    <span className="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-green-700">Bs.</span>
                                    <input
                                        id="cash-received"
                                        type="number"
                                        inputMode="decimal"
                                        min={cartTotal}
                                        step="0.01"
                                        value={cashReceived}
                                        onChange={event => setCashReceived(event.target.value)}
                                        placeholder="Ej. 50.00"
                                        autoFocus
                                        aria-invalid={showCashPaymentError}
                                        aria-describedby="cash-payment-help"
                                        className={`min-h-[52px] w-full rounded-xl border-2 bg-white py-3 pl-12 pr-4 text-2xl font-black outline-none transition-colors ${showCashPaymentError ? 'border-amber-400 focus:border-amber-500' : 'border-green-300 focus:border-green-600'}`}
                                    />
                                </div>

                                <div className="mt-3 flex flex-wrap gap-2" aria-label="Montos rápidos">
                                    <button
                                        type="button"
                                        onClick={() => setCashReceived(cartTotal.toFixed(2))}
                                        className="min-h-[44px] rounded-xl border border-green-300 bg-white px-4 py-2 text-sm font-bold text-green-800 hover:bg-green-100"
                                    >
                                        Monto exacto
                                    </button>
                                    {suggestedBills.map(amount => (
                                        <button
                                            key={amount}
                                            type="button"
                                            onClick={() => setCashReceived(amount.toFixed(2))}
                                            className="min-h-[44px] min-w-[64px] rounded-xl border border-green-300 bg-white px-4 py-2 text-sm font-bold text-green-800 hover:bg-green-100"
                                        >
                                            Bs. {amount}
                                        </button>
                                    ))}
                                </div>

                                <div id="cash-payment-help" aria-live="polite" className="mt-4 space-y-3">
                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="rounded-xl bg-white p-3 border border-green-200">
                                            <p className="text-xs font-bold uppercase tracking-wide text-gray-500">Recibido</p>
                                            <p className="mt-1 text-lg font-black text-gray-900">
                                                {hasValidCashReceived ? `Bs. ${cashReceivedAmount.toFixed(2)}` : '—'}
                                            </p>
                                        </div>
                                        <div className="rounded-xl bg-white p-3 border border-green-200">
                                            <p className="text-xs font-bold uppercase tracking-wide text-gray-500">Total a Pagar</p>
                                            <p className="mt-1 text-lg font-black text-gray-900">Bs. {cartTotal.toFixed(2)}</p>
                                        </div>
                                    </div>

                                    {/* CAMBIO - Prominente */}
                                    {hasValidCashReceived && !cashPaymentIncomplete && (
                                        <div className="rounded-2xl bg-green-600 p-5 text-center shadow-lg">
                                            <p className="text-sm font-bold uppercase tracking-widest text-green-100 mb-1">💵 CAMBIO A DEVOLVER</p>
                                            <p className="text-5xl font-black text-white tracking-tight">
                                                Bs. {cashChange.toFixed(2)}
                                            </p>
                                            {cashChange === 0 && (
                                                <p className="text-green-200 text-sm mt-1">Pago exacto ✓</p>
                                            )}
                                        </div>
                                    )}
                                </div>

                                {cashPaymentIncomplete && (
                                    <p role={showCashPaymentError ? 'alert' : undefined} className={`mt-3 text-sm font-semibold ${showCashPaymentError ? 'text-amber-800' : 'text-green-800'}`}>
                                        {showCashPaymentError && hasValidCashReceived
                                            ? `Faltan Bs. ${(cartTotal - cashReceivedAmount).toFixed(2)} para completar el pago.`
                                            : showCashPaymentError
                                                ? 'Ingresa un monto válido.'
                                                : 'Ingresa el monto recibido para calcular el cambio.'}
                                    </p>
                                )}

                            </div>
                        )}

                        {/* Mixed Payment Details */}
                        {paymentMethod === 'Mixed' && (
                            <div className="mb-6 bg-orange-50 p-4 rounded-xl border border-orange-100">
                                <h4 className="font-bold text-orange-900 mb-3 text-sm">Detalles de Pago Mixto</h4>
                                <div className="flex gap-4">
                                    <div className="flex-1">
                                        <label className="block text-xs font-bold text-orange-700 mb-1">Monto Efectivo (Bs.)</label>
                                        <input type="number" value={mixedCashAmount} onChange={e => setMixedCashAmount(e.target.value)} className="w-full px-3 py-2 rounded-lg border-orange-200" placeholder="0.00" />
                                    </div>
                                    <div className="flex-1">
                                        <label className="block text-xs font-bold text-orange-700 mb-1">Monto QR (Bs.)</label>
                                        <input type="number" value={mixedQrAmount} onChange={e => setMixedQrAmount(e.target.value)} className="w-full px-3 py-2 rounded-lg border-orange-200" placeholder="0.00" />
                                    </div>
                                </div>
                                <div className="mt-3 text-right text-sm font-bold text-orange-900">
                                    Total ingresado: Bs. {((parseFloat(mixedCashAmount)||0) + (parseFloat(mixedQrAmount)||0)).toFixed(2)} / {cartTotal.toFixed(2)}
                                </div>
                            </div>
                        )}

                        <div className="mt-auto pt-4 border-t border-gray-100 flex items-center justify-between">
                            <span className="text-3xl font-black text-[#1A1A1A]">Bs. {cartTotal.toFixed(2)}</span>
                            <button 
                                onClick={submitCheckout}
                                disabled={cashPaymentIncomplete || isSubmittingCheckout}
                                className="bg-[#1A1A1A] text-white px-8 py-4 rounded-xl font-bold text-lg hover:bg-black transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                {isSubmittingCheckout ? 'COBRANDO...' : 'CONFIRMAR PAGO'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Close Session Modal (Arqueo) */}
            {showCloseSessionModal && activeSession && (
                <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl p-8 max-w-md w-full shadow-2xl relative overflow-hidden">
                        <div className="flex justify-between items-center mb-6">
                            <h2 className="text-2xl font-black text-gray-900 flex items-center gap-3">
                                <ReceiptText className="text-red-500" size={28} />
                                Cierre de Caja
                            </h2>
                            <button onClick={downloadPDF} className="text-blue-600 hover:text-blue-800 flex items-center gap-1 text-sm font-bold bg-blue-50 px-3 py-1.5 rounded-lg transition-colors">
                                <DollarSign size={16} />
                                Descargar PDF
                            </button>
                        </div>
                        
                        <div className="space-y-4 mb-8">
                            <div className="flex justify-between items-center py-2 border-b border-gray-100">
                                <span className="text-gray-500 font-medium">Fondo Inicial</span>
                                <span className="font-bold">Bs. {activeSession.opening_balance}</span>
                            </div>
                            <div className="flex justify-between items-center py-2 border-b border-gray-100">
                                <span className="text-gray-500 font-medium">Ventas en Efectivo</span>
                                <span className="font-bold text-green-600">+ Bs. {(expectedCash - parseFloat(activeSession.opening_balance ?? 0)).toFixed(2)}</span>
                            </div>
                            <div className="flex justify-between items-center py-2 border-b border-gray-100">
                                <span className="text-gray-500 font-medium">Ventas QR/Tarjeta</span>
                                <span className="font-bold text-blue-600">+ Bs. 0.00 (Simulado)</span>
                            </div>
                            <div className="flex justify-between items-center py-2 border-b border-gray-100">
                                <span className="text-gray-500 font-medium">Gastos de Caja</span>
                                <span className="font-bold text-red-600">- Bs. {totalExpenses.toFixed(2)}</span>
                            </div>
                            <div className="flex justify-between items-center py-3 bg-gray-50 px-3 rounded-lg mt-4 border border-gray-200">
                                <span className="text-lg font-bold text-gray-900">Efectivo físico esperado</span>
                                <span className="text-xl font-black text-gray-900">Bs. {expectedCash.toFixed(2)}</span>
                            </div>
                        </div>

                                                <div className="space-y-3 border-t border-gray-100 pt-4">
                            <label className="block text-sm font-semibold text-gray-700">
                                Efectivo contado (Bs.)
                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value={countedCash}
                                    onChange={(event) => setCountedCash(event.target.value)}
                                    className="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-lg font-bold text-gray-900 focus:border-primary focus:outline-none"
                                />
                            </label>
                            <label className="block text-sm font-semibold text-gray-700">
                                Observación (opcional)
                                <input
                                    type="text"
                                    value={closingNotes}
                                    onChange={(event) => setClosingNotes(event.target.value)}
                                    placeholder="Ej. Caja del 31 de julio"
                                    className="mt-1 w-full rounded-xl border border-gray-300 px-3 py-2 text-gray-900 focus:border-primary focus:outline-none"
                                />
                            </label>
                        </div>

                        <div className="flex gap-3">
                            <button onClick={() => setShowCloseSessionModal(false)} className="flex-1 py-3 bg-gray-100 text-gray-700 font-bold rounded-xl hover:bg-gray-200">
                                Cancelar
                            </button>
                            <button disabled={isClosingSession} onClick={handleCloseSession} className="flex-1 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60 flex items-center justify-center gap-2">
                                {isClosingSession ? 'Cerrando...' : 'Cerrar definitivo'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Expense Modal */}
            {showExpenseModal && (
                <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl p-8 max-w-sm w-full shadow-2xl relative overflow-hidden">
                        <button onClick={() => setShowExpenseModal(false)} className="absolute top-4 right-4 text-gray-400 hover:text-gray-900">
                            <X size={20} />
                        </button>
                        <h2 className="text-xl font-black text-gray-900 mb-6 flex items-center gap-2">
                            <Minus className="text-orange-500" />
                            Registrar Gasto
                        </h2>
                        
                        <div className="space-y-4">
                            <div>
                                <label className="block text-sm font-bold text-gray-700 mb-2">Motivo del Gasto</label>
                                <input type="text" value={expenseReason} onChange={e => setExpenseReason(e.target.value)} placeholder="Ej: Pasajes, Agua..." className="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-orange-500 focus:ring-0" />
                            </div>
                            <div>
                                <label className="block text-sm font-bold text-gray-700 mb-2">Monto (Bs.)</label>
                                <input type="number" value={expenseAmount} onChange={e => setExpenseAmount(e.target.value)} placeholder="0.00" className="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-orange-500 focus:ring-0 text-xl font-bold" />
                            </div>
                            <button onClick={handleRegisterExpense} className="w-full bg-orange-500 text-white py-4 rounded-xl font-bold hover:bg-orange-600 transition-colors mt-2">
                                Registrar Gasto
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Open Session Modal */}
            {showOpenSessionModal && (
                <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl p-10 max-w-md w-full shadow-2xl relative overflow-hidden">
                        <div className="absolute top-0 right-0 w-32 h-32 bg-green-50 rounded-bl-full -z-10"></div>
                        <div className="w-16 h-16 bg-green-100 text-green-600 rounded-2xl flex items-center justify-center mb-6">
                            <Wallet size={32} />
                        </div>
                        <h2 className="text-3xl font-black text-gray-900 mb-2 tracking-tight">Iniciar Turno</h2>
                        <p className="text-gray-500 mb-8">Para empezar a vender, por favor declara el efectivo inicial en tu caja (Fondo de cambio).</p>
                        
                        <form onSubmit={handleOpenSession}>
                            <div className="mb-8">
                                <label className="block text-sm font-bold text-gray-700 mb-2 uppercase tracking-wide">
                                    Monto Inicial en Caja (Bs.)
                                </label>
                                <div className="relative">
                                    <span className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold">Bs.</span>
                                    <input 
                                        type="number" 
                                        step="0.10"
                                        required
                                        value={openingBalance}
                                        onChange={e => setOpeningBalance(e.target.value)}
                                        className="w-full pl-12 pr-4 py-4 rounded-xl border-2 border-gray-200 focus:border-[#1A1A1A] focus:ring-0 text-xl font-bold transition-colors"
                                        placeholder="0.00"
                                        autoFocus
                                    />
                                </div>
                            </div>

                            <button 
                                type="submit"
                                className="w-full bg-[#1A1A1A] text-white py-4 rounded-xl font-bold text-lg hover:bg-black transition-colors flex justify-center items-center gap-2"
                            >
                                <Check />
                                Abrir Caja y Vender
                            </button>
                            
                            <Link href="/dashboard" className="block text-center mt-6 text-gray-500 font-medium hover:text-gray-900">
                                Volver al Dashboard
                            </Link>
                        </form>
                    </div>
                </div>
            )}
            {/* Modals Extras */}
            {showHistoryModal && (
                <HistoryModal 
                    onClose={() => setShowHistoryModal(false)}
                    onEditTicket={(ticket) => {
                        setEditingTicket(ticket);
                        setCart([]);
                    }}
                />
            )}

            {showWebOrdersModal && (
                <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl w-full max-w-2xl max-h-[80vh] overflow-hidden shadow-2xl">
                        <div className="p-6 border-b border-gray-100 flex justify-between items-center">
                            <div>
                                <h2 className="text-xl font-black text-gray-900">Pedidos de la tienda web</h2>
                                <p className="text-sm text-gray-500">Pendientes de preparación, entrega o despacho.</p>
                            </div>
                            <button onClick={() => setShowWebOrdersModal(false)} className="p-2 text-gray-400 hover:text-gray-800"><X size={22} /></button>
                        </div>
                        <div className="p-6 overflow-y-auto max-h-[60vh] space-y-3">
                            {webOrders.length === 0 ? (
                                <p className="text-center text-gray-500 py-8">No hay pedidos web pendientes.</p>
                            ) : webOrders.map(order => (
                                <div key={order.id} className="border border-orange-100 bg-orange-50/40 rounded-2xl p-4">
                                    <div className="flex justify-between gap-4">
                                        <div>
                                            <p className="font-bold text-gray-900">{order.number}</p>
                                            <p className="text-sm text-gray-600">{order.customer?.name || 'Cliente web'} · {new Date(order.created_at).toLocaleString()}</p>
                                        </div>
                                        <span className="h-fit text-xs font-bold bg-white border border-orange-200 text-orange-700 px-2 py-1 rounded-full">{order.status}</span>
                                    </div>
                                    <ul className="mt-3 text-sm text-gray-700 space-y-1">
                                        {order.lines?.map((line: any) => <li key={line.id}>{line.quantity_ordered} × {line.variant?.product?.name || 'Producto'}</li>)}
                                    </ul>
                                </div>
                            ))}
                        </div>
                        <div className="p-4 bg-gray-50 flex justify-end">
                            <button onClick={() => setShowWebOrdersModal(false)} className="px-5 py-2.5 rounded-xl bg-gray-900 text-white font-bold">Cerrar</button>
                        </div>
                    </div>
                </div>
            )}

            {showBakeModal && (
                <BakeModal
                    onClose={() => setShowBakeModal(false)}
                />
            )}
            {showCakeSliceModal && (
                <CakeSliceModal onClose={() => setShowCakeSliceModal(false)} onCompleted={fetchProducts} />
            )}

            {showSuccessModal && (
                <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl w-full max-w-sm p-8 text-center shadow-2xl animate-in zoom-in-95 duration-200">
                        <div className="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <Check className="text-green-600" size={40} />
                        </div>
                        <h3 className="text-2xl font-black text-gray-900 mb-2">
                            {successTicketData?.message}
                        </h3>
                        <p className="text-gray-500 mb-4">
                            {successTicketData?.editing ? 'Total de la adición' : 'Total cobrado'}: Bs. {successTicketData?.total.toFixed(2)}
                        </p>
                        {successTicketData?.payment_method === 'Cash' && (
                            <div className="mb-6 grid grid-cols-2 gap-3 rounded-2xl bg-green-50 p-4 text-left">
                                <div>
                                    <p className="text-xs font-bold uppercase tracking-wide text-green-700">Recibido</p>
                                    <p className="mt-1 text-lg font-black text-green-950">Bs. {Number(successTicketData?.cash_received || 0).toFixed(2)}</p>
                                </div>
                                <div>
                                    <p className="text-xs font-bold uppercase tracking-wide text-green-700">Cambio entregado</p>
                                    <p className="mt-1 text-2xl font-black text-green-950">Bs. {Number(successTicketData?.change_due || 0).toFixed(2)}</p>
                                </div>
                            </div>
                        )}
                        <div className="space-y-3">
                            <button 
                                onClick={() => setShowSuccessModal(false)}
                                className="w-full py-4 rounded-xl font-bold bg-black text-white hover:bg-gray-800 transition-colors flex items-center justify-center gap-2"
                            >
                                <ReceiptText size={20} />
                                {successTicketData?.editing ? 'Cerrar Edición' : 'Imprimir Recibo'}
                            </button>
                            {!successTicketData?.editing && (
                                <button 
                                    onClick={() => setShowSuccessModal(false)}
                                    className="w-full py-4 rounded-xl font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 transition-colors"
                                >
                                    Nueva Venta
                                </button>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
