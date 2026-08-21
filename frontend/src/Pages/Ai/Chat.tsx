import { Head } from '@inertiajs/react';
import { useState, useRef, useEffect } from 'react';
import { Bot, Send, User, Sparkles, AlertCircle } from 'lucide-react';

import { Layout } from '@/Shared/Layout';

export default function AiChatFull() {
  const [messages, setMessages] = useState<any[]>([]);
  const [input, setInput] = useState('');
  const [loading, setLoading] = useState(false);
  const [sessionId] = useState(`sess-${Math.floor(Math.random()*10000)}`); // mock session ID
  const bottomRef = useRef<HTMLDivElement>(null);

  // Initial welcome message
  useEffect(() => {
    setMessages([
      { id: '1', role: 'assistant', content: '¡Hola! Soy Kamelie Copilot 🤖. Puedo ayudarte a analizar ventas, consultar inventario crítico o guiarte en el uso del ERP. ¿En qué puedo ayudarte hoy?' }
    ]);
  }, []);

  // Scroll to bottom
  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages, loading]);

  const sendMessage = async () => {
    if (!input.trim() || loading) return;

    const userText = input.trim();
    setInput('');
    const newMessages = [...messages, { id: Date.now().toString(), role: 'user', content: userText }];
    setMessages(newMessages);
    setLoading(true);

    try {
      const res = await fetch('/api/v1/ai/chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_id: sessionId, message: userText })
      });
      const data = await res.json();
      
      setMessages([...newMessages, { id: Date.now().toString() + 'ai', role: 'assistant', content: data.reply }]);
    } catch (err) {
      setMessages([...newMessages, { id: Date.now().toString() + 'err', role: 'assistant', content: 'Hubo un error de conexión con la IA.' }]);
    } finally {
      setLoading(false);
    }
  };

  const breadcrumbs = [
    { label: 'Inteligencia Artificial' }
  ];

  return (
    <Layout breadcrumbs={breadcrumbs}>
      <div className="flex-1 bg-gray-50 flex flex-col h-[calc(100vh-4rem)]">
        <Head title="Kamelie Copilot (AI)" />
        
        {/* Header */}
        <header className="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 shadow-sm flex-shrink-0">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
              <Bot size={24} />
            </div>
            <div>
              <h1 className="text-xl font-bold text-gray-900 flex items-center gap-2">Kamelie Copilot <Sparkles size={16} className="text-amber-400" /></h1>
              <p className="text-xs text-gray-500">Asistente Inteligente de Negocios (OpenAI GPT-4o-mini)</p>
            </div>
          </div>
        </header>

        {/* Chat Area */}
        <div className="flex-1 overflow-y-auto p-8 max-w-4xl mx-auto w-full flex flex-col gap-6">
          {messages.map((msg) => (
            <div key={msg.id} className={`flex gap-4 ${msg.role === 'user' ? 'flex-row-reverse' : ''}`}>
              <div className={`w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 ${msg.role === 'user' ? 'bg-indigo-100 text-indigo-700' : 'bg-purple-600 text-white'}`}>
                {msg.role === 'user' ? <User size={20} /> : <Bot size={20} />}
              </div>
              <div className={`max-w-[80%] rounded-2xl px-5 py-3 ${msg.role === 'user' ? 'bg-indigo-600 text-white shadow-md rounded-tr-sm' : 'bg-white border border-gray-200 text-gray-800 shadow-sm rounded-tl-sm'}`}>
                <p className="whitespace-pre-wrap leading-relaxed">{msg.content}</p>
              </div>
            </div>
          ))}

          {loading && (
            <div className="flex gap-4">
              <div className="w-10 h-10 rounded-full bg-purple-600 text-white flex items-center justify-center flex-shrink-0">
                <Bot size={20} />
              </div>
              <div className="bg-white border border-gray-200 shadow-sm rounded-2xl rounded-tl-sm px-5 py-4 flex items-center gap-2">
                <div className="w-2 h-2 bg-purple-400 rounded-full animate-bounce"></div>
                <div className="w-2 h-2 bg-purple-400 rounded-full animate-bounce" style={{ animationDelay: '0.2s' }}></div>
                <div className="w-2 h-2 bg-purple-400 rounded-full animate-bounce" style={{ animationDelay: '0.4s' }}></div>
              </div>
            </div>
          )}
          <div ref={bottomRef} />
        </div>

        {/* Input Area */}
        <div className="bg-white border-t border-gray-200 p-4 flex-shrink-0">
          <div className="max-w-4xl mx-auto">
            <div className="flex items-center gap-2 bg-yellow-50 text-yellow-800 text-xs px-3 py-2 rounded-lg mb-3 w-fit">
              <AlertCircle size={14} /> La IA puede cometer errores. Verifica la información financiera importante.
            </div>
            <div className="relative">
              <input 
                type="text" 
                value={input}
                onChange={(e) => setInput(e.target.value)}
                onKeyDown={(e) => e.key === 'Enter' && sendMessage()}
                placeholder="Pregúntale a Copilot sobre ventas, clientes, o cómo usar el ERP..." 
                className="w-full bg-gray-50 border border-gray-200 rounded-xl pl-4 pr-14 py-4 focus:ring-2 focus:ring-purple-200 outline-none shadow-inner"
                disabled={loading}
              />
              <button 
                onClick={sendMessage}
                disabled={loading || !input.trim()}
                className="absolute right-2 top-1/2 -translate-y-1/2 p-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 transition-colors"
              >
                <Send size={18} />
              </button>
            </div>
          </div>
        </div>
      </div>
    </Layout>
  );
}
