/**
 * Configuration i18n — next-intl
 * Routing multilingue FR/EN avec détection automatique de la langue du navigateur.
 * Structure des URLs : /fr/biens, /en/properties
 */

// ── i18n.config.ts ────────────────────────────────────────────────────────────
import { notFound } from 'next/navigation';
import { getRequestConfig } from 'next-intl/server';

export const locales = ['fr', 'en'] as const;
export const defaultLocale = 'fr' as const;
export type Locale = (typeof locales)[number];

export default getRequestConfig(async ({ locale }) => {
  // Valider que la locale reçue est supportée
  if (! locales.includes(locale as Locale)) notFound();

  return {
    messages: (await import(`../messages/${locale}.json`)).default,
    timeZone: 'Africa/Douala',
    now: new Date(),
    formats: {
      number: {
        currency: {
          style:    'decimal',
          maximumFractionDigits: 0,
        },
      },
      dateTime: {
        short: {
          day:   'numeric',
          month: 'short',
          year:  'numeric',
        },
        long: {
          day:     'numeric',
          month:   'long',
          year:    'numeric',
          hour:    '2-digit',
          minute:  '2-digit',
        },
      },
    },
  };
});


// ── middleware.ts (racine du projet) ──────────────────────────────────────────
import createMiddleware from 'next-intl/middleware';

export default createMiddleware({
  locales,
  defaultLocale,
  localePrefix: 'always', // ex: /fr/biens, /en/properties

  // Détection automatique de la langue selon :
  // 1. Cookie 'NEXT_LOCALE' (préférence utilisateur)
  // 2. Header 'Accept-Language'
  // 3. Fallback vers defaultLocale
  localeDetection: true,
});

export const config = {
  // Exclure les routes qui ne nécessitent pas de locale
  matcher: [
    '/((?!api|_next/static|_next/image|favicon.ico|icons|screenshots|manifest.json|sw.js).*)',
  ],
};


// ── navigation.ts — Helpers de navigation typés ──────────────────────────────
import {
  createLocalizedPathnameNavigation,
  Pathnames,
} from 'next-intl/navigation';

// Mapping des chemins traduits entre les locales
export const pathnames = {
  '/':                   '/',
  '/biens':              { fr: '/biens',              en: '/properties'       },
  '/biens/[slug]':       { fr: '/biens/[slug]',       en: '/properties/[slug]'},
  '/auth/connexion':     { fr: '/auth/connexion',     en: '/auth/login'       },
  '/auth/inscription':   { fr: '/auth/inscription',   en: '/auth/register'    },
  '/dashboard':          '/dashboard',
  '/reservations/[id]':  '/reservations/[id]',
  '/paiement/[id]':      { fr: '/paiement/[id]',      en: '/payment/[id]'     },
  '/hors-ligne':         { fr: '/hors-ligne',          en: '/offline'          },
} satisfies Pathnames<typeof locales>;

export const { Link, redirect, usePathname, useRouter } =
  createLocalizedPathnameNavigation({ locales, pathnames });


// ── hooks/useLocale.ts ────────────────────────────────────────────────────────
/**
 * Hook pour changer de langue et persister la préférence en cookie.
 */
import { useTransition } from 'react';
import { useRouter as useNextRouter, usePathname as useNextPathname } from 'next/navigation';

export function useLanguageSwitcher() {
  const router   = useNextRouter();
  const pathname = useNextPathname();
  const [isPending, startTransition] = useTransition();

  const switchLocale = (newLocale: Locale) => {
    // Mettre à jour le cookie (persist préférence 1 an)
    document.cookie = `NEXT_LOCALE=${newLocale};path=/;max-age=${365 * 24 * 60 * 60};SameSite=Lax`;

    startTransition(() => {
      // Remplacer le segment de locale dans l'URL courante
      const segments = pathname.split('/');
      segments[1] = newLocale;
      router.replace(segments.join('/') || '/');
    });
  };

  return { switchLocale, isPending };
}
