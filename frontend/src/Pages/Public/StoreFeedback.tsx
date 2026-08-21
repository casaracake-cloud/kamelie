import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { Star, CheckCircle, User } from 'lucide-react';
import { Head } from '@inertiajs/react';

interface StaffMember {
    id: string;
    first_name: string;
    last_name: string;
    photo_url?: string | null;
}

export default function StoreFeedback() {
    const companyId = new URLSearchParams(window.location.search).get('company_id');
    const [staff, setStaff] = useState<StaffMember[]>([]);
    const [selectedStaff, setSelectedStaff] = useState<StaffMember | null>(null);
    const [step, setStep] = useState(1);
    
    const [attentionStars, setAttentionStars] = useState(0);
    const [speedStars, setSpeedStars] = useState(0);
    const [presentationStars, setPresentationStars] = useState(0);
    const [comments, setComments] = useState('');
    const [isSubmitting, setIsSubmitting] = useState(false);

    useEffect(() => {
        const fetchStaff = async () => {
            try {
                // Se usa la ruta con el prefijo /api que definimos
                if (!companyId) return;
                const res = await axios.get('/api/public/store/staff', { params: { company_id: companyId } });
                setStaff(res.data);
            } catch (err) {
                console.error("Error cargando personal", err);
            }
        };
        fetchStaff();
    }, []);

    const handleSubmit = async () => {
        if (!selectedStaff) return;
        if (attentionStars === 0 || speedStars === 0 || presentationStars === 0) {
            alert('Por favor califica todas las categorías.');
            return;
        }

        setIsSubmitting(true);
        try {
            await axios.post('/api/public/store/feedback', {
                user_id: selectedStaff.id,
                company_id: companyId,
                attention_stars: attentionStars,
                speed_stars: speedStars,
                presentation_stars: presentationStars,
                comments
            });
            setStep(3);
        } catch (err) {
            console.error("Error al enviar calificación", err);
            alert('Ocurrió un error. Intenta nuevamente.');
            setIsSubmitting(false);
        }
    };

    const StarRating = ({ value, onChange, label }: { value: number, onChange: (val: number) => void, label: string }) => {
        return (
            <div className="mb-4">
                <p className="text-sm font-semibold text-gray-700 mb-2">{label}</p>
                <div className="flex gap-2">
                    {[1, 2, 3, 4, 5].map(star => (
                        <button
                            key={star}
                            onClick={() => onChange(star)}
                            className={`p-2 rounded-full transition-colors ${
                                star <= value ? 'text-yellow-400 hover:text-yellow-500' : 'text-gray-300 hover:text-gray-400'
                            }`}
                        >
                            <Star className="w-8 h-8" fill={star <= value ? 'currentColor' : 'none'} />
                        </button>
                    ))}
                </div>
            </div>
        );
    };

    return (
        <div className="min-h-screen bg-gray-50 p-4 font-sans">
            <Head title="Califica tu Atención - Kamelie" />
            
            <div className="max-w-md mx-auto bg-white rounded-2xl shadow-xl overflow-hidden mt-8 border border-gray-100">
                <div className="bg-purple-900 p-6 text-center">
                    <h1 className="text-2xl font-black text-white tracking-tight">Kamelie</h1>
                    <p className="text-purple-200 mt-1 text-sm">Tu opinión nos ayuda a mejorar</p>
                </div>

                <div className="p-6">
                    {step === 1 && (
                        <div className="animate-fade-in">
                            <h2 className="text-xl font-bold text-gray-800 mb-6 text-center">¿Quién te atendió hoy?</h2>
                            {staff.length === 0 ? (
                                <p className="text-center text-gray-500">Cargando personal...</p>
                            ) : (
                                <div className="grid grid-cols-2 gap-4">
                                    {staff.map(person => (
                                        <div 
                                            key={person.id}
                                            onClick={() => {
                                                setSelectedStaff(person);
                                                setStep(2);
                                            }}
                                            className="border-2 border-gray-100 rounded-xl p-4 text-center cursor-pointer hover:border-purple-500 hover:bg-purple-50 transition-all group"
                                        >
                                            <div className="w-16 h-16 mx-auto bg-purple-100 rounded-full flex items-center justify-center mb-3 group-hover:scale-105 transition-transform">
                                                <User className="w-8 h-8 text-purple-600" />
                                            </div>
                                            <p className="font-bold text-gray-800">{person.first_name}</p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}

                    {step === 2 && selectedStaff && (
                        <div className="animate-fade-in">
                            <button 
                                onClick={() => setStep(1)}
                                className="text-sm text-purple-600 font-semibold mb-4 hover:underline"
                            >
                                ← Volver
                            </button>
                            
                            <div className="flex items-center gap-4 mb-6 pb-4 border-b border-gray-100">
                                <div className="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                                    <User className="w-6 h-6 text-purple-600" />
                                </div>
                                <div>
                                    <p className="text-sm text-gray-500">Calificando a:</p>
                                    <p className="font-bold text-lg text-gray-800">{selectedStaff.first_name} {selectedStaff.last_name}</p>
                                </div>
                            </div>

                            <StarRating label="Amabilidad y Atención" value={attentionStars} onChange={setAttentionStars} />
                            <StarRating label="Rapidez en el Servicio" value={speedStars} onChange={setSpeedStars} />
                            <StarRating label="Presentación del Producto" value={presentationStars} onChange={setPresentationStars} />

                            <div className="mt-6 mb-6">
                                <label className="block text-sm font-semibold text-gray-700 mb-2">Comentarios (Opcional)</label>
                                <textarea 
                                    className="w-full border border-gray-200 rounded-xl p-3 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none transition-all"
                                    rows={3}
                                    placeholder="¿Alguna sugerencia o felicitación?"
                                    value={comments}
                                    onChange={e => setComments(e.target.value)}
                                ></textarea>
                            </div>

                            <button
                                onClick={handleSubmit}
                                disabled={isSubmitting}
                                className="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-4 rounded-xl shadow-lg transition-all disabled:opacity-50"
                            >
                                {isSubmitting ? 'Enviando...' : 'Enviar Calificación'}
                            </button>
                        </div>
                    )}

                    {step === 3 && (
                        <div className="text-center py-8 animate-fade-in">
                            <CheckCircle className="w-20 h-20 text-green-500 mx-auto mb-6" />
                            <h2 className="text-2xl font-black text-gray-800 mb-2">¡Gracias por tu tiempo!</h2>
                            <p className="text-gray-600 mb-8">Tu calificación nos ayuda a seguir mejorando para darte el mejor servicio.</p>
                            
                            <button 
                                onClick={() => {
                                    setStep(1);
                                    setSelectedStaff(null);
                                    setAttentionStars(0);
                                    setSpeedStars(0);
                                    setPresentationStars(0);
                                    setComments('');
                                }}
                                className="text-purple-600 font-bold hover:underline"
                            >
                                Calificar a otra persona
                            </button>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
