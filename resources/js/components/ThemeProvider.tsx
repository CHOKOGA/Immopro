'use client';

/**
 * ThemeProvider — Mode sombre avec next-themes.
 * Zéro flash, persiste en localStorage, respecte l'OS.
 */

import { ThemeProvider as NextThemesProvider } from 'next-themes';
import { ReactNode, useEffect, useState, useRef } from 'react';
import { Sun, Moon, Monitor } from 'lucide-react';

// ── ThemeProvider — Enveloppe l'application ───────────────────────────────────
export function ThemeProvider({ children }: { children: ReactNode }) {
  return (
    <NextThemesProvider
      attribute="class"          // Applique class="dark" sur <html>
      defaultTheme="system"      // Suit l'OS par défaut
      enableSystem               // Detect prefers-color-scheme
      disableTransitionOnChange  // Évite le flash de couleur au changement
      storageKey="immoaprica-theme"
    >
      {children}
    </NextThemesProvider>
  );
}

/**
 * ThemeSwitcher — Bouton de bascule clair/sombre/système.
 * Accessible avec rôle radiogroup et aria-checked.
 */
export function ThemeSwitcher() {
  const { theme, setTheme } = require('next-themes').useTheme();
  const [mounted, setMounted] = useState(false);

  // Éviter l'hydration mismatch
  useEffect(() => setMounted(true), []);
  if (! mounted) return <div className="w-24 h-8 bg-gray-100 dark:bg-gray-800 rounded-lg animate-pulse" aria-hidden="true"/>;

  const options = [
    { value: 'light',  label: 'Clair',   icon: Sun    },
    { value: 'system', label: 'Auto',    icon: Monitor },
    { value: 'dark',   label: 'Sombre',  icon: Moon   },
  ] as const;

  return (
    <div
      role="radiogroup"
      aria-label="Thème de l'interface"
      className="flex bg-gray-100 dark:bg-gray-800 rounded-xl p-1 gap-0.5"
    >
      {options.map(({ value, label, icon: Icon }) => (
        <button
          key={value}
          role="radio"
          aria-checked={theme === value}
          onClick={() => setTheme(value)}
          title={label}
          className={[
            'flex items-center justify-center w-8 h-8 rounded-lg transition-all',
            theme === value
              ? 'bg-white dark:bg-gray-700 shadow-sm text-gray-900 dark:text-white'
              : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300',
          ].join(' ')}
        >
          <Icon size={14} aria-hidden="true" />
          <span className="sr-only">{label}</span>
        </button>
      ))}
    </div>
  );
}


// ── LanguageSwitcher — Sélecteur de langue accessible ────────────────────────
export function LanguageSwitcher() {
  const { locale, switchLocale, isPending } = require('../hooks/useAccessibility').useLanguageSwitcher();
  const [isOpen, setIsOpen] = useState(false);
  const buttonRef = useRef<HTMLButtonElement>(null);
  const menuRef   = useRef<HTMLDivElement>(null);

  const languages = [
    { code: 'fr', label: 'Français', flag: '🇨🇲' },
    { code: 'en', label: 'English',  flag: '🇬🇧' },
  ];

  // Fermer le menu si clic dehors
  useEffect(() => {
    const handleClick = (e: MouseEvent) => {
      if (! menuRef.current?.contains(e.target as Node) &&
          ! buttonRef.current?.contains(e.target as Node)) {
        setIsOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClick);
    return () => document.removeEventListener('mousedown', handleClick);
  }, []);

  const current = languages.find((l) => l.code === locale) ?? languages[0];

  return (
    <div className="relative">
      <button
        ref={buttonRef}
        onClick={() => setIsOpen((v) => ! v)}
        aria-haspopup="listbox"
        aria-expanded={isOpen}
        aria-label={`Langue : ${current.label}`}
        disabled={isPending}
        className="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors disabled:opacity-50"
      >
        <span aria-hidden="true">{current.flag}</span>
        <span className="font-medium">{current.code.toUpperCase()}</span>
        <svg width="10" height="10" viewBox="0 0 10 10" className={`transition-transform ${isOpen ? 'rotate-180' : ''}`} aria-hidden="true">
          <path d="M1 3l4 4 4-4" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round"/>
        </svg>
      </button>

      {isOpen && (
        <div
          ref={menuRef}
          role="listbox"
          aria-label="Sélection de la langue"
          className="absolute right-0 top-full mt-1.5 w-36 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg overflow-hidden z-50"
        >
          {languages.map((lang) => (
            <button
              key={lang.code}
              role="option"
              aria-selected={locale === lang.code}
              onClick={() => { switchLocale(lang.code); setIsOpen(false); }}
              className={[
                'w-full flex items-center gap-2.5 px-3 py-2.5 text-sm text-left transition-colors',
                locale === lang.code
                  ? 'bg-green-50 dark:bg-green-900/30 text-green-700 dark:text-green-300 font-medium'
                  : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700',
              ].join(' ')}
            >
              <span aria-hidden="true">{lang.flag}</span>
              {lang.label}
              {locale === lang.code && (
                <span className="ml-auto text-green-600" aria-hidden="true">✓</span>
              )}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}


// ── PWAInstallPrompt — Invite à installer l'application ──────────────────────
export function PWAInstallPrompt() {
  const [deferredPrompt, setDeferredPrompt] = useState<any>(null);
  const [isVisible, setIsVisible] = useState(false);
  const [isDismissed, setIsDismissed] = useState(false);

  useEffect(() => {
    // L'utilisateur a déjà fermé le prompt
    if (localStorage.getItem('pwa-install-dismissed')) return;

    const handler = (e: Event) => {
      e.preventDefault();
      setDeferredPrompt(e);
      setIsVisible(true);
    };

    window.addEventListener('beforeinstallprompt', handler);
    return () => window.removeEventListener('beforeinstallprompt', handler);
  }, []);

  const handleInstall = async () => {
    if (! deferredPrompt) return;
    deferredPrompt.prompt();

    const { outcome } = await deferredPrompt.userChoice;
    if (outcome === 'accepted') {
      setIsVisible(false);
    }
    setDeferredPrompt(null);
  };

  const handleDismiss = () => {
    setIsVisible(false);
    setIsDismissed(true);
    localStorage.setItem('pwa-install-dismissed', '1');
  };

  if (! isVisible || isDismissed) return null;

  return (
    <div
      role="dialog"
      aria-labelledby="pwa-install-title"
      aria-describedby="pwa-install-desc"
      className="fixed bottom-4 left-4 right-4 sm:left-auto sm:right-4 sm:w-80 z-[9997] bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-xl p-4"
    >
      <div className="flex items-start gap-3">
        {/* Icône */}
        <div className="w-10 h-10 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center flex-shrink-0">
          <span className="text-xl" aria-hidden="true">📱</span>
        </div>

        <div className="flex-1 min-w-0">
          <p id="pwa-install-title" className="text-sm font-semibold text-gray-900 dark:text-white">
            Installer l'application
          </p>
          <p id="pwa-install-desc" className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Accédez à ImmoAfrica depuis votre écran d'accueil, même sans connexion.
          </p>
        </div>

        <button
          onClick={handleDismiss}
          aria-label="Fermer l'invite d'installation"
          className="flex-shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
        >
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
            <path d="M1 1l12 12M13 1L1 13" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round"/>
          </svg>
        </button>
      </div>

      <div className="flex gap-2 mt-4">
        <button onClick={handleDismiss}
          className="flex-1 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
          Pas maintenant
        </button>
        <button onClick={handleInstall}
          className="flex-1 py-2 rounded-xl bg-green-600 text-white text-sm font-medium hover:bg-green-700 transition-colors">
          Installer
        </button>
      </div>
    </div>
  );
}


// ── OfflineBanner — Indique la perte de connexion ─────────────────────────────
export function OfflineBanner() {
  const [isOnline, setIsOnline] = useState(true);

  useEffect(() => {
    setIsOnline(navigator.onLine);
    const handleOnline  = () => setIsOnline(true);
    const handleOffline = () => setIsOnline(false);

    window.addEventListener('online',  handleOnline);
    window.addEventListener('offline', handleOffline);
    return () => {
      window.removeEventListener('online',  handleOnline);
      window.removeEventListener('offline', handleOffline);
    };
  }, []);

  if (isOnline) return null;

  return (
    <div
      role="alert"
      aria-live="assertive"
      className="fixed top-0 left-0 right-0 z-[10000] bg-amber-500 text-white text-sm text-center py-2 px-4 font-medium"
    >
      Vous êtes hors ligne — Certaines fonctionnalités ne sont pas disponibles
    </div>
  );
}
