import { Head } from '@inertiajs/react';
import { Star, MessageCircleHeart, Heart } from 'lucide-react';
import { useState, useEffect } from 'react';
import axios from 'axios';

export default function VendorProfile({ slug }: { slug: string }) {
    const [rating, setRating] = useState(5);
    const [hoveredRating, setHoveredRating] = useState(0);
    const [comment, setComment] = useState('');
    const [isSubmitted, setIsSubmitted] = useState(false);

    // In a real app we'd fetch the vendor name using the slug
    // For prototype we'll hardcode a display name
    const vendorName = "Tu Asesora"; 

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        // In a real app, this would post to an open public API endpoint linking the slug to the user
        // await axios.post(`/api/public/rate/${slug}`, { rating, comment });
        setIsSubmitted(true);
    };

    if (isSubmitted) {
        return (
            <div className="min-h-screen bg-pink-50 flex items-center justify-center p-4">
                <div className="bg-white rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl shadow-pink-100">
                    <div className="w-20 h-20 bg-pink-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <Heart className="w-10 h-10 text-pink-500 fill-pink-500" />
                    </div>
                    <h2 className="text-2xl font-bold text-gray-900 mb-2">¡Gracias por calificarnos!</h2>
                    <p className="text-gray-500">Tu opinión nos ayuda a mejorar y premia el esfuerzo de nuestro personal.</p>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-gray-50 flex items-center justify-center p-4">
            <Head title="Califica mi atención" />

            <div className="bg-white rounded-3xl p-8 max-w-sm w-full shadow-2xl relative overflow-hidden">
                <div className="absolute top-0 left-0 w-full h-32 bg-gradient-to-br from-pink-400 to-orange-400 z-0"></div>
                
                <div className="relative z-10 text-center mt-12">
                    <div className="w-24 h-24 bg-white rounded-full mx-auto p-1 shadow-lg mb-4">
                        <div className="w-full h-full rounded-full bg-gray-200 flex items-center justify-center text-3xl font-bold text-gray-400">
                            A
                        </div>
                    </div>
                    <h1 className="text-2xl font-bold text-gray-900">¡Hola! Soy Ariel</h1>
                    <p className="text-gray-500 mt-1 mb-8">¿Qué tal estuvo mi atención hoy?</p>

                    <form onSubmit={handleSubmit} className="space-y-6">
                        <div className="flex justify-center gap-2">
                            {[1, 2, 3, 4, 5].map((star) => (
                                <button
                                    key={star}
                                    type="button"
                                    onClick={() => setRating(star)}
                                    onMouseEnter={() => setHoveredRating(star)}
                                    onMouseLeave={() => setHoveredRating(0)}
                                    className="p-1 transition-transform hover:scale-110 focus:outline-none"
                                >
                                    <Star 
                                        className={`w-10 h-10 transition-colors ${
                                            star <= (hoveredRating || rating) 
                                            ? 'fill-amber-400 text-amber-400' 
                                            : 'fill-gray-100 text-gray-200'
                                        }`} 
                                    />
                                </button>
                            ))}
                        </div>
                        <div className="text-center h-6">
                            <span className="text-amber-500 font-medium">
                                {rating === 5 && '¡Excelente!'}
                                {rating === 4 && 'Muy buena'}
                                {rating === 3 && 'Normal'}
                                {rating === 2 && 'Mala'}
                                {rating === 1 && 'Muy mala'}
                            </span>
                        </div>

                        <div>
                            <textarea
                                value={comment}
                                onChange={(e) => setComment(e.target.value)}
                                placeholder="Déjame un comentario (opcional)..."
                                className="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pink-500/20 focus:border-pink-500 resize-none h-24 text-sm"
                            />
                        </div>

                        <button
                            type="submit"
                            className="w-full bg-gradient-to-r from-pink-500 to-orange-400 text-white font-bold py-3.5 rounded-xl shadow-lg shadow-pink-500/30 hover:shadow-pink-500/50 hover:scale-[1.02] transition-all flex justify-center items-center gap-2"
                        >
                            <MessageCircleHeart className="w-5 h-5" />
                            Enviar Calificación
                        </button>
                    </form>
                </div>
            </div>
        </div>
    );
}
