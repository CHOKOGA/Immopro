'use client';

/**
 * Hooks et composants d'accessibilité — WCAG 2.1 AA
 * Implémente : focus management, skip links, live regions,
 * reduced motion, keyboard navigation et contraste.
 */

import {
  useEffect, useRef, useCallback, useState, createContext,
  useContext, ReactNode, KeyboardEvent,
} from 'react';

// ── 1. SkipLink — Permet aux lecteurs d'écran de sauter la navigation ─────────
export function SkipLink() {
  return (
    <a
      href="#main-content"
      className={[
        // Invisible sauf au focus (pour les utilisateurs clavier / lecteurs d'écran)
        'sr-only focus:not-sr-only',
        'focus:fixed focus:top-4 focus:left-4 focus:z-[9999]',
        'focus:px-4 focus:py-2 focus:rounded-lg',
        'focus:bg-green-600 focus:text-white focus:font-medium focus:text-sm',
        'focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-green-600',
      ].join(' ')}
    >
      Aller au contenu principal
    </a>
  );
}


// ── 2. useFocusTrap — Piège le focus dans une zone (modale, drawer, menu) ─────
export function useFocusTrap(isActive: boolean) {
  const containerRef = useRef<HTMLElement | null>(null);

  useEffect(() => {
    if (! isActive || ! containerRef.current) return;

    const container = containerRef.current;

    // Éléments focusables WCAG-conformes
    const FOCUSABLE = [
      'a[href]',
      'button:not([disabled])',
      'input:not([disabled])',
      'select:not([disabled])',
      'textarea:not([disabled])',
      '[tabindex]:not([tabindex="-1"])',
    ].join(', ');

    const focusable = Array.from(container.querySelectorAll<HTMLElement>(FOCUSABLE))
      .filter((el) => ! el.closest('[aria-hidden="true"]'));

    const first = focusable[0];
    const last  = focusable[focusable.length - 1];

    // Focus initial sur le premier élément focusable
    first?.focus();

    const handleKeyDown = (e: globalThis.KeyboardEvent) => {
      if (e.key !== 'Tab') return;

      if (e.shiftKey) {
        // Shift+Tab : si on est sur le premier → aller au dernier
        if (document.activeElement === first) {
          e.preventDefault();
          last?.focus();
        }
      } else {
        // Tab : si on est sur le dernier → aller au premier
        if (document.activeElement === last) {
          e.preventDefault();
          first?.focus();
        }
      }
    };

    container.addEventListener('keydown', handleKeyDown);
    return () => container.removeEventListener('keydown', handleKeyDown);
  }, [isActive]);

  return containerRef;
}


// ── 3. useFocusReturn — Restaure le focus à l'élément déclencheur ─────────────
export function useFocusReturn() {
  const triggerRef = useRef<HTMLElement | null>(null);

  const saveTrigger = useCallback(() => {
    triggerRef.current = document.activeElement as HTMLElement;
  }, []);

  const returnFocus = useCallback(() => {
    // Délai micro-task pour laisser le DOM se mettre à jour
    setTimeout(() => triggerRef.current?.focus(), 0);
  }, []);

  return { saveTrigger, returnFocus };
}


// ── 4. useReducedMotion — Respecte la préférence OS prefers-reduced-motion ────
export function useReducedMotion(): boolean {
  const [prefersReduced, setPrefersReduced] = useState(false);

  useEffect(() => {
    const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
    setPrefersReduced(mq.matches);

    const handler = (e: MediaQueryListEvent) => setPrefersReduced(e.matches);
    mq.addEventListener('change', handler);
    return () => mq.removeEventListener('change', handler);
  }, []);

  return prefersReduced;
}


// ── 5. LiveRegion — Zone d'annonces pour lecteurs d'écran ─────────────────────
// Utilisé pour les toasts, les résultats de recherche, les changements de statut

interface LiveRegionProps {
  message: string;
  politeness?: 'polite' | 'assertive'; // 'polite' = attend, 'assertive' = interrompt
  clearAfter?: number; // ms avant effacement automatique
}

export function LiveRegion({ message, politeness = 'polite', clearAfter = 5000 }: LiveRegionProps) {
  const [current, setCurrent] = useState(message);

  useEffect(() => {
    // Forcer une réannonce en vidant puis remettant le message
    setCurrent('');
    const t1 = setTimeout(() => setCurrent(message), 50);
    const t2 = clearAfter ? setTimeout(() => setCurrent(''), clearAfter) : 0;
    return () => { clearTimeout(t1); if (t2) clearTimeout(t2); };
  }, [message, clearAfter]);

  return (
    <div
      role="status"
      aria-live={politeness}
      aria-atomic="true"
      className="sr-only"
    >
      {current}
    </div>
  );
}


// ── 6. Accessible Modal ───────────────────────────────────────────────────────
interface AccessibleModalProps {
  isOpen:    boolean;
  onClose:   () => void;
  title:     string;
  children:  ReactNode;
  size?:     'sm' | 'md' | 'lg';
  hideClose?: boolean;
}

export function AccessibleModal({
  isOpen, onClose, title, children, size = 'md', hideClose = false,
}: AccessibleModalProps) {
  const trapRef   = useFocusTrap(isOpen);
  const { returnFocus } = useFocusReturn();
  const titleId   = `modal-title-${Math.random().toString(36).slice(2, 9)}`;

  useEffect(() => {
    if (isOpen) {
      // Bloquer le scroll du body
      document.body.style.overflow = 'hidden';
    } else {
      document.body.style.overflow = '';
      returnFocus();
    }
    return () => { document.body.style.overflow = ''; };
  }, [isOpen, returnFocus]);

  // Fermeture avec Escape
  useEffect(() => {
    if (! isOpen) return;
    const handleKey = (e: globalThis.KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', handleKey);
    return () => document.removeEventListener('keydown', handleKey);
  }, [isOpen, onClose]);

  if (! isOpen) return null;

  const sizeClass = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-2xl' }[size];

  return (
    // Overlay — clic en dehors ferme la modale
    <div
      role="presentation"
      className="fixed inset-0 z-50 flex items-center justify-center p-4"
      onClick={(e) => { if (e.target === e.currentTarget) onClose(); }}
    >
      {/* Backdrop */}
      <div className="absolute inset-0 bg-black/50" aria-hidden="true" />

      {/* Contenu de la modale */}
      <div
        ref={trapRef as React.RefObject<HTMLDivElement>}
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        className={`relative w-full ${sizeClass} bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-6`}
      >
        {/* En-tête */}
        <div className="flex items-center justify-between mb-4">
          <h2
            id={titleId}
            className="text-lg font-semibold text-gray-900 dark:text-white"
          >
            {title}
          </h2>
          {! hideClose && (
            <button
              onClick={onClose}
              aria-label="Fermer la boîte de dialogue"
              className="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
            >
              <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                <path d="M1 1l12 12M13 1L1 13" stroke="currentColor" strokeWidth="2" strokeLinecap="round"/>
              </svg>
            </button>
          )}
        </div>

        {children}
      </div>
    </div>
  );
}


// ── 7. Toast System — Notifications accessibles avec live region ──────────────
export type ToastType = 'success' | 'error' | 'warning' | 'info';

interface Toast {
  id: string;
  type: ToastType;
  message: string;
  duration?: number;
}

interface ToastContextValue {
  toasts:     Toast[];
  addToast:   (message: string, type?: ToastType, duration?: number) => void;
  removeToast:(id: string) => void;
  success:    (message: string) => void;
  error:      (message: string) => void;
  warning:    (message: string) => void;
  info:       (message: string) => void;
}

const ToastContext = createContext<ToastContextValue | null>(null);

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([]);

  const addToast = useCallback((message: string, type: ToastType = 'info', duration = 5000) => {
    const id = Math.random().toString(36).slice(2, 9);
    setToasts((prev) => [...prev, { id, type, message, duration }]);

    if (duration > 0) {
      setTimeout(() => setToasts((prev) => prev.filter((t) => t.id !== id)), duration);
    }
  }, []);

  const removeToast = useCallback((id: string) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  return (
    <ToastContext.Provider value={{
      toasts,
      addToast,
      removeToast,
      success: (m) => addToast(m, 'success'),
      error:   (m) => addToast(m, 'error', 8000),
      warning: (m) => addToast(m, 'warning'),
      info:    (m) => addToast(m, 'info'),
    }}>
      {children}
      <ToastContainer toasts={toasts} onRemove={removeToast} />
    </ToastContext.Provider>
  );
}

export const useToast = () => {
  const ctx = useContext(ToastContext);
  if (! ctx) throw new Error('useToast doit être utilisé dans un ToastProvider');
  return ctx;
};

function ToastContainer({ toasts, onRemove }: { toasts: Toast[]; onRemove: (id: string) => void }) {
  const prefersReduced = useReducedMotion();
  const lastMessage    = toasts[toasts.length - 1]?.message ?? '';

  const iconMap: Record<ToastType, string> = {
    success: '✓',
    error:   '✕',
    warning: '⚠',
    info:    'ℹ',
  };

  const colorMap: Record<ToastType, string> = {
    success: 'bg-green-50 dark:bg-green-900/30 border-green-200 dark:border-green-800 text-green-800 dark:text-green-300',
    error:   'bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-800 text-red-800 dark:text-red-300',
    warning: 'bg-amber-50 dark:bg-amber-900/30 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300',
    info:    'bg-green-50 dark:bg-green-900/30 border-green-200 dark:border-green-800 text-green-800 dark:text-green-300',
  };

  return (
    <>
      {/* Live region pour les lecteurs d'écran */}
      <LiveRegion
        message={lastMessage}
        politeness={toasts.some((t) => t.type === 'error') ? 'assertive' : 'polite'}
      />

      {/* Rendu visuel */}
      <div
        aria-label="Notifications"
        aria-live="polite"
        className="fixed bottom-4 right-4 z-[9998] flex flex-col gap-2 max-w-sm w-full px-4 sm:px-0"
      >
        {toasts.map((toast) => (
          <div
            key={toast.id}
            role="alert"
            className={[
              'flex items-start gap-3 px-4 py-3 rounded-xl border shadow-md',
              colorMap[toast.type],
              prefersReduced ? '' : 'animate-in slide-in-from-right-4 duration-300',
            ].join(' ')}
          >
            <span className="font-bold text-sm mt-0.5 flex-shrink-0" aria-hidden="true">
              {iconMap[toast.type]}
            </span>
            <p className="text-sm flex-1">{toast.message}</p>
            <button
              onClick={() => onRemove(toast.id)}
              aria-label="Fermer la notification"
              className="flex-shrink-0 opacity-60 hover:opacity-100 transition-opacity"
            >
              <svg width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                <path d="M1 1l10 10M11 1L1 11" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round"/>
              </svg>
            </button>
          </div>
        ))}
      </div>
    </>
  );
}


// ── 8. VisuallyHidden — Cache visuellement mais conserve pour a11y ────────────
export function VisuallyHidden({ children }: { children: ReactNode }) {
  return <span className="sr-only">{children}</span>;
}


// ── 9. useKeyboardNavigation — Navigation clavier dans les listes ─────────────
export function useKeyboardNavigation(
  itemCount: number,
  onSelect:  (index: number) => void
) {
  const [activeIndex, setActiveIndex] = useState(-1);

  const handleKeyDown = useCallback((e: KeyboardEvent<HTMLElement>) => {
    switch (e.key) {
      case 'ArrowDown':
        e.preventDefault();
        setActiveIndex((i) => Math.min(i + 1, itemCount - 1));
        break;
      case 'ArrowUp':
        e.preventDefault();
        setActiveIndex((i) => Math.max(i - 1, 0));
        break;
      case 'Enter':
      case ' ':
        e.preventDefault();
        if (activeIndex >= 0) onSelect(activeIndex);
        break;
      case 'Escape':
        setActiveIndex(-1);
        break;
      case 'Home':
        e.preventDefault();
        setActiveIndex(0);
        break;
      case 'End':
        e.preventDefault();
        setActiveIndex(itemCount - 1);
        break;
    }
  }, [activeIndex, itemCount, onSelect]);

  return { activeIndex, setActiveIndex, handleKeyDown };
}
