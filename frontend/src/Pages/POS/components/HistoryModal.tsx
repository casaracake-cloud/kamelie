import React, { useState, useEffect } from 'react';
import { X, Receipt, Ban, Plus, Clock, FileText, CheckCircle2 } from 'lucide-react';
import axios from 'axios';

interface TicketLine {
    id: string;
    product_name: string;
    quantity: number;
    unit_price: string;
    subtotal: string;
}

interface Ticket {
    id: string;
    ticket_number: string;
    total_amount: string;
    payment_method: string;
    cash_received?: string | null;
    change_due?: string | null;
    status: string;
    sales_channel: string;
    created_at: string;
    lines: TicketLine[];
}

interface HistoryModalProps {
    onClose: () => void;
    onEditTicket: (ticket: Ticket) => void;
}

export default function HistoryModal({ onClose, onEditTicket }: HistoryModalProps) {
    const [tickets, setTickets] = useState<Ticket[]>([]);
    const [loading, setLoading] = useState(true);
    const [selectedTicket, setSelectedTicket] = useState<Ticket | null>(null);

    useEffect(() => {
        fetchTickets();
    }, []);

    const fetchTickets = async () => {
        try {
            setLoading(true);
            const res = await axios.get('/api/pos/tickets');
            setTickets(res.data);
        } catch (error) {
            console.error('Error fetching tickets', error);
        } finally {
            setLoading(false);
        }
    };

    const handleVoid = async (id: string) => {
        if (!confirm('¿Estás seguro de que deseas anular esta venta? Esta acción no se puede deshacer.')) return;
        try {
            await axios.post(`/api/pos/tickets/${id}/void`);
            fetchTickets();
            setSelectedTicket(null);
        } catch (error) {
            console.error('Error voiding ticket', error);
            alert('Error al anular el ticket');
        }
    };

    return (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div className="bg-white rounded-3xl w-full max-w-5xl shadow-2xl overflow-hidden flex h-[85vh]">
                
                {/* Left Side: Ticket List */}
                <div className="w-1/2 border-r border-gray-100 flex flex-col bg-gray-50/50">
                    <div className="p-6 border-b border-gray-100 flex items-center justify-between bg-white">
                        <div>
                            <h2 className="text-2xl font-black text-gray-900">Historial de Ventas</h2>
                            <p className="text-sm text-gray-500 mt-1">Ventas recientes</p>
                        </div>
                        <button onClick={onClose} className="p-2 hover:bg-gray-100 rounded-full transition-colors text-gray-400 hover:text-gray-600">
                            <X size={24} />
                        </button>
                    </div>
                    
                    <div className="flex-1 overflow-y-auto p-4 space-y-3">
                        {loading ? (
                            <div className="flex items-center justify-center h-40">
                                <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
                            </div>
                        ) : tickets.length === 0 ? (
                            <div className="text-center py-12 text-gray-400">
                                <Receipt size={48} className="mx-auto mb-4 opacity-50" />
                                <p>No hay ventas registradas hoy</p>
                            </div>
                        ) : (
                            tickets.map(ticket => (
                                <button
                                    key={ticket.id}
                                    onClick={() => setSelectedTicket(ticket)}
                                    className={`w-full text-left p-4 rounded-2xl border transition-all ${
                                        selectedTicket?.id === ticket.id 
                                        ? 'border-black bg-black text-white shadow-lg scale-[1.02]' 
                                        : 'border-gray-200 bg-white hover:border-gray-300 hover:shadow-md'
                                    }`}
                                >
                                    <div className="flex justify-between items-start mb-2">
                                        <div>
                                            <span className={`text-xs font-bold px-2 py-1 rounded-full ${
                                                ticket.status === 'Voided' ? 'bg-red-100 text-red-600' : 
                                                selectedTicket?.id === ticket.id ? 'bg-white/20 text-white' : 'bg-green-100 text-green-700'
                                            }`}>
                                                {ticket.status === 'Voided' ? 'Anulado' : 'Completado'}
                                            </span>
                                        </div>
                                        <div className={`text-sm font-medium ${selectedTicket?.id === ticket.id ? 'text-gray-300' : 'text-gray-500'} flex items-center gap-1`}>
                                            <Clock size={14} />
                                            {new Date(ticket.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                                        </div>
                                    </div>
                                    <div className="flex justify-between items-end">
                                        <div>
                                            <p className={`font-black text-lg ${selectedTicket?.id === ticket.id ? 'text-white' : 'text-gray-900'}`}>
                                                {ticket.ticket_number}
                                            </p>
                                            <p className={`text-sm ${selectedTicket?.id === ticket.id ? 'text-gray-300' : 'text-gray-500'}`}>
                                                {ticket.payment_method} • {ticket.sales_channel}
                                            </p>
                                        </div>
                                        <p className="text-xl font-bold">
                                            Bs. {parseFloat(ticket.total_amount).toFixed(2)}
                                        </p>
                                    </div>
                                </button>
                            ))
                        )}
                    </div>
                </div>

                {/* Right Side: Ticket Details */}
                <div className="w-1/2 bg-white flex flex-col">
                    {selectedTicket ? (
                        <>
                            <div className="p-8 flex-1 overflow-y-auto">
                                <div className="text-center mb-8">
                                    <div className="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
                                        <FileText size={32} className="text-gray-900" />
                                    </div>
                                    <h3 className="text-2xl font-black text-gray-900">{selectedTicket.ticket_number}</h3>
                                    <p className="text-gray-500 mt-1">{new Date(selectedTicket.created_at).toLocaleString()}</p>
                                    
                                    {selectedTicket.status === 'Voided' && (
                                        <div className="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-red-50 text-red-600 font-bold">
                                            <Ban size={18} />
                                            Ticket Anulado
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-4 mb-8">
                                    <h4 className="font-bold text-gray-900 uppercase tracking-wider text-sm border-b pb-2">Productos</h4>
                                    {selectedTicket.lines.map(line => (
                                        <div key={line.id} className="flex justify-between items-center text-sm">
                                            <div className="flex items-center gap-3">
                                                <span className="font-medium text-gray-900">{line.quantity}x</span>
                                                <span className="text-gray-600">{line.product_name}</span>
                                            </div>
                                            <span className="font-medium">Bs. {parseFloat(line.subtotal).toFixed(2)}</span>
                                        </div>
                                    ))}
                                </div>

                                <div className="border-t pt-4 space-y-2">
                                    <div className="flex justify-between text-gray-500">
                                        <span>Subtotal</span>
                                        <span>Bs. {parseFloat(selectedTicket.total_amount).toFixed(2)}</span>
                                    </div>
                                    <div className="flex justify-between text-xl font-black text-gray-900 pt-2 border-t">
                                        <span>Total pagado</span>
                                        <span>Bs. {parseFloat(selectedTicket.total_amount).toFixed(2)}</span>
                                    </div>
                                    {selectedTicket.payment_method === 'Cash' && selectedTicket.cash_received != null && (
                                        <>
                                            <div className="flex justify-between text-gray-600">
                                                <span>Efectivo recibido</span>
                                                <span>Bs. {parseFloat(selectedTicket.cash_received).toFixed(2)}</span>
                                            </div>
                                            <div className="flex justify-between rounded-lg bg-green-50 px-3 py-2 font-bold text-green-800">
                                                <span>Cambio entregado</span>
                                                <span>Bs. {parseFloat(selectedTicket.change_due || '0').toFixed(2)}</span>
                                            </div>
                                        </>
                                    )}
                                </div>
                            </div>
                            
                            <div className="p-6 bg-gray-50 border-t border-gray-100 flex gap-4">
                                <button 
                                    onClick={() => handleVoid(selectedTicket.id)}
                                    disabled={selectedTicket.status === 'Voided'}
                                    className="flex-1 py-4 rounded-xl font-bold border-2 border-red-100 text-red-600 hover:bg-red-50 disabled:opacity-50 disabled:hover:bg-transparent transition-all flex items-center justify-center gap-2"
                                >
                                    <Ban size={20} />
                                    Anular
                                </button>
                                <button 
                                    onClick={() => {
                                        onEditTicket(selectedTicket);
                                        onClose();
                                    }}
                                    disabled={selectedTicket.status === 'Voided'}
                                    className="flex-1 py-4 rounded-xl font-bold bg-black text-white hover:bg-gray-800 disabled:opacity-50 disabled:hover:bg-black transition-all flex items-center justify-center gap-2 shadow-lg"
                                >
                                    <Plus size={20} />
                                    Agregar Items
                                </button>
                            </div>
                        </>
                    ) : (
                        <div className="flex-1 flex items-center justify-center text-gray-400 flex-col p-8 text-center">
                            <Receipt size={64} className="mb-4 opacity-20" />
                            <p className="text-lg font-medium text-gray-600">Selecciona un ticket</p>
                            <p className="text-sm">Haz clic en un ticket de la lista para ver sus detalles o realizar acciones sobre él.</p>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
