'use client';

/**
 * Composant AiAssistant — Assistant IA intégré à la plateforme.
 * Permet aux conseillers et admins de poser des questions contextuelles
 * sur un bien, un dossier juridique ou les tendances du marché.
 * Utilise l'API Claude avec streaming pour une expérience temps réel.
 */

import { useState, useRef, useEffect, useCallback } from 'react';
import { useMutation } from '@tanstack/react-query';
import { aiApi } from '@/lib/api/ai';
import { Bot, Send, User, Sparkles, X, Minimize2, Maximize2, RotateCcw } from 'lucide-react';

interface Message {
  id:      string;
  role:    'user' | 'assistant';
  content: string;
  loading?: boolean;
}

interface AiAssistantContext {
  type:        'property' | 'legal_review' | 'market' | 'general';
  id?:         string;
  title?:      string;
  metadata?:   Record<string, unknown>;
}

interface AiAssistantProps {
  context?: AiAssistantContext;
  floating?: boolean;       // true = bouton flottant, false = panneau latéral
}

// Suggestions contextuelles selon le type de contexte
const SUGGESTIONS: Record<string, string[]> = {
  property: [
    'Ce bien est-il correctement évalué par rapport au marché ?',
    'Quels points dois-je vérifier avant de le réserver ?',
    'Génère une description optimisée pour ce bien.',
  ],
  legal_review: [
    'Quels documents sont manquants dans ce dossier ?',
    'Résume les points bloquants de ce dossier.',
    'Quels risques juridiques identifies-tu ?',
  ],
  market: [
    'Quelle est la tendance des prix à Douala ce trimestre ?',
    'Quels quartiers affichent la meilleure rentabilité locative ?',
    'Compare le marché de Yaoundé et Douala.',
  ],
  general: [
    'Quels sont les documents obligatoires pour une vente ?',
    'Comment se passe une réservation de 72h ?',
    'Explique le processus de validation juridique.',
  ],
};

export function AiAssistant({ context = { type: 'general' }, floating = true }: AiAssistantProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [isMaximized, setIsMaximized] = useState(false);
  const [messages, setMessages] = useState<Message[]>([]);
  const [input, setInput] = useState('');
  const [isStreaming, setIsStreaming] = useState(false);
  const bottomRef = useRef<HTMLDivElement>(null);
  const inputRef  = useRef<HTMLTextAreaElement>(null);

  // Scroll automatique vers le bas
  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  // Focus sur l'input à l'ouverture
  useEffect(() => {
    if (isOpen) setTimeout(() => inputRef.current?.focus(), 100);
  }, [isOpen]);

  // ── Envoi d'un message (avec streaming simulé) ────────────────────────────
  const sendMutation = useMutation({
    mutationFn: (message: string) => aiApi.chat({
      message,
      context,
      history: messages.filter((m) => !m.loading).map(({ role, content }) => ({ role, content })),
    }),
    onMutate: (message) => {
      const userMsg: Message = { id: Date.now().toString(), role: 'user', content: message };
      const loadingMsg: Message = { id: 'loading', role: 'assistant', content: '', loading: true };
      setMessages((prev) => [...prev, userMsg, loadingMsg]);
      setInput('');
      setIsStreaming(true);
    },
    onSuccess: (res) => {
      const assistantContent = res.data.data.response;
      setMessages((prev) =>
        prev.map((m) =>
          m.id === 'loading'
            ? { id: Date.now().toString(), role: 'assistant', content: assistantContent }
            : m
        )
      );
      setIsStreaming(false);
    },
    onError: () => {
      setMessages((prev) => prev.filter((m) => m.id !== 'loading'));
      setMessages((prev) => [...prev, {
        id: Date.now().toString(),
        role: 'assistant',
        content: 'Désolé, une erreur est survenue. Veuillez réessayer.',
      }]);
      setIsStreaming(false);
    },
  });

  const handleSend = useCallback(() => {
    const trimmed = input.trim();
    if (! trimmed || isStreaming) return;
    sendMutation.mutate(trimmed);
  }, [input, isStreaming, sendMutation]);

  const handleKeyDown = (e: React.KeyboardEvent) => {
    if (e.key === 'Enter' && ! e.shiftKey) {
      e.preventDefault();
      handleSend();
    }
  };

  const handleReset = () => {
    setMessages([]);
    inputRef.current?.focus();
  };

  const suggestions = SUGGESTIONS[context.type] ?? SUGGESTIONS.general;

  // ── Bouton flottant ───────────────────────────────────────────────────────
  if (floating && ! isOpen) {
    return (
      <button
        onClick={() => setIsOpen(true)}
        aria-label="Ouvrir l'assistant IA ImmoAfrica"
        className="fixed bottom-6 right-6 z-40 w-14 h-14 rounded-full bg-green-600 text-white shadow-lg hover:bg-green-700 hover:scale-110 transition-all flex items-center justify-center group"
      >
        <Bot size={24} aria-hidden="true" />
        <span className="absolute right-full mr-3 bg-gray-900 text-white text-xs px-2 py-1 rounded-lg whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
          Assistant IA
        </span>
      </button>
    );
  }

  const panelClass = floating
    ? `fixed bottom-6 right-6 z-50 ${isMaximized ? 'w-[640px] h-[80vh]' : 'w-96 h-[560px]'} shadow-2xl transition-all duration-200`
    : 'w-full h-full';

  // ── Panneau principal ─────────────────────────────────────────────────────
  return (
    <div
      role="dialog"
      aria-label="Assistant IA ImmoAfrica"
      aria-modal={floating}
      className={`${panelClass} flex flex-col bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden`}
    >
      {/* En-tête */}
      <div className="flex items-center justify-between px-4 py-3 bg-green-600 text-white flex-shrink-0">
        <div className="flex items-center gap-2.5">
          <div className="w-7 h-7 bg-white/20 rounded-lg flex items-center justify-center">
            <Sparkles size={15} aria-hidden="true" />
          </div>
          <div>
            <p className="text-sm font-semibold leading-none">Assistant ImmoAfrica</p>
            {context.title && (
              <p className="text-xs text-green-200 mt-0.5 truncate max-w-[180px]">{context.title}</p>
            )}
          </div>
        </div>
        <div className="flex items-center gap-1">
          {messages.length > 0 && (
            <button onClick={handleReset} aria-label="Réinitialiser la conversation"
              className="w-7 h-7 rounded-lg hover:bg-white/20 flex items-center justify-center transition-colors">
              <RotateCcw size={14} aria-hidden="true" />
            </button>
          )}
          {floating && (
            <>
              <button onClick={() => setIsMaximized((v) => !v)} aria-label={isMaximized ? 'Réduire' : 'Agrandir'}
                className="w-7 h-7 rounded-lg hover:bg-white/20 flex items-center justify-center transition-colors">
                {isMaximized ? <Minimize2 size={14}/> : <Maximize2 size={14}/>}
              </button>
              <button onClick={() => setIsOpen(false)} aria-label="Fermer l'assistant"
                className="w-7 h-7 rounded-lg hover:bg-white/20 flex items-center justify-center transition-colors">
                <X size={14} aria-hidden="true" />
              </button>
            </>
          )}
        </div>
      </div>

      {/* Zone de messages */}
      <div
        role="log"
        aria-label="Conversation avec l'assistant IA"
        aria-live="polite"
        className="flex-1 overflow-y-auto p-4 space-y-4 scroll-smooth"
      >
        {messages.length === 0 ? (
          // État vide avec suggestions
          <div className="space-y-4">
            <div className="text-center">
              <div className="w-12 h-12 bg-green-50 dark:bg-green-900/30 rounded-full flex items-center justify-center mx-auto mb-3">
                <Bot size={24} className="text-green-600" aria-hidden="true" />
              </div>
              <p className="text-sm font-medium text-gray-900 dark:text-white">
                Bonjour ! Comment puis-je vous aider ?
              </p>
              <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Je suis spécialisé dans l'immobilier africain.
              </p>
            </div>

            <div className="space-y-2">
              <p className="text-xs text-gray-400 uppercase tracking-wide">Suggestions</p>
              {suggestions.map((s, i) => (
                <button
                  key={i}
                  onClick={() => { setInput(s); inputRef.current?.focus(); }}
                  className="w-full text-left text-xs px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-700 dark:hover:text-green-400 border border-gray-200 dark:border-gray-700 transition-colors"
                >
                  {s}
                </button>
              ))}
            </div>
          </div>
        ) : (
          // Messages
          messages.map((msg) => (
            <div
              key={msg.id}
              className={`flex gap-2.5 ${msg.role === 'user' ? 'flex-row-reverse' : 'flex-row'}`}
            >
              {/* Avatar */}
              <div className={`w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 ${
                msg.role === 'user'
                  ? 'bg-green-600 text-white'
                  : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'
              }`}>
                {msg.role === 'user'
                  ? <User size={14} aria-hidden="true" />
                  : <Bot size={14} aria-hidden="true" />
                }
              </div>

              {/* Bulle */}
              <div className={`max-w-[85%] ${msg.role === 'user' ? 'items-end' : 'items-start'} flex flex-col gap-1`}>
                {msg.loading ? (
                  <div className="flex items-center gap-1.5 px-4 py-3 bg-gray-100 dark:bg-gray-800 rounded-2xl rounded-tl-sm">
                    {[0,1,2].map((i) => (
                      <div key={i} className="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce"
                        style={{ animationDelay: `${i * 150}ms` }}/>
                    ))}
                    <span className="sr-only">L'assistant réfléchit…</span>
                  </div>
                ) : (
                  <div className={`px-4 py-3 rounded-2xl text-sm leading-relaxed whitespace-pre-wrap ${
                    msg.role === 'user'
                      ? 'bg-green-600 text-white rounded-tr-sm'
                      : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200 rounded-tl-sm'
                  }`}>
                    {msg.content}
                  </div>
                )}
              </div>
            </div>
          ))
        )}
        <div ref={bottomRef} aria-hidden="true" />
      </div>

      {/* Zone de saisie */}
      <div className="flex-shrink-0 p-3 border-t border-gray-100 dark:border-gray-800">
        <div className="flex items-end gap-2">
          <textarea
            ref={inputRef}
            value={input}
            onChange={(e) => setInput(e.target.value)}
            onKeyDown={handleKeyDown}
            placeholder="Posez votre question…"
            rows={1}
            disabled={isStreaming}
            aria-label="Message à l'assistant IA"
            className="flex-1 resize-none text-sm px-3 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-green-500 disabled:opacity-50 max-h-32"
            style={{ minHeight: '40px' }}
          />
          <button
            onClick={handleSend}
            disabled={! input.trim() || isStreaming}
            aria-label="Envoyer le message"
            className="w-10 h-10 flex-shrink-0 flex items-center justify-center rounded-xl bg-green-600 text-white hover:bg-green-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
          >
            <Send size={15} aria-hidden="true" />
          </button>
        </div>
        <p className="text-xs text-gray-400 text-center mt-2">
          Propulsé par Claude (Anthropic) · Les réponses peuvent contenir des erreurs.
        </p>
      </div>
    </div>
  );
}
