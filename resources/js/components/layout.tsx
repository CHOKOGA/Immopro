/**
 * Layout racine — app/[locale]/layout.tsx
 * Intègre : PWA, i18n (next-intl), mode sombre, accessibilité WCAG 2.1 AA.
 * Ce fichier est le point d'entrée de toutes les pages.
 */

import type { Metadata, Viewport } from 'next';
import { NextIntlClientProvider, useMessages } from 'next-intl';
import { Geist, Geist_Mono } from 'next/font/google';
import { ThemeProvider, PWAInstallPrompt, OfflineBanner } from '@/components/ThemeProvider';
import { ToastProvider } from '@/hooks/useAccessibility';
import { SkipLink } from '@/hooks/useAccessibility';
import { locales } from '@/i18n/i18n.config';
import '@/app/globals.css';

// ── Polices ───────────────────────────────────────────────────────────────────
const geistSans = Geist({
  variable: '--font-sans',
  subsets:  ['latin'],
  display:  'swap',          // text reste lisible pendant le chargement
  preload:  true,
});

const geistMono = Geist_Mono({
  variable: '--font-mono',
  subsets:  ['latin'],
  display:  'swap',
});

// ── Metadata statique (enrichie dynamiquement par page) ───────────────────────
export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_APP_URL ?? 'https://immoaprica.com'),
  title: {
    default:  'ImmoAfrica — Immobilier africain de confiance',
    template: '%s | ImmoAfrica',
  },
  description: 'La plateforme immobilière de référence en Afrique francophone. Achetez, vendez et louez en toute sécurité avec validation juridique.',
  keywords:    ['immobilier', 'Cameroun', 'Côte d\'Ivoire', 'Sénégal', 'achat', 'location', 'vente maison'],
  authors:     [{ name: 'ImmoAfrica' }],
  creator:     'ImmoAfrica',
  publisher:   'ImmoAfrica',

  // Open Graph
  openGraph: {
    type:        'website',
    locale:      'fr_FR',
    alternateLocale: ['en_US'],
    siteName:    'ImmoAfrica',
    title:       'ImmoAfrica — Immobilier africain de confiance',
    description: 'La plateforme immobilière de référence en Afrique francophone.',
    images: [{
      url:    '/og-image.jpg',
      width:  1200,
      height: 630,
      alt:    'ImmoAfrica — Plateforme immobilière africaine',
    }],
  },

  // Twitter Card
  twitter: {
    card:        'summary_large_image',
    title:       'ImmoAfrica',
    description: 'Immobilier africain de confiance',
    images:      ['/og-image.jpg'],
  },

  // PWA
  manifest: '/manifest.json',
  appleWebApp: {
    capable:           true,
    statusBarStyle:    'default',
    title:             'ImmoAfrica',
    startupImage:      [{ url: '/icons/splash-2048x2732.png' }],
  },

  // Icônes
  icons: {
    icon:    [
      { url: '/icons/icon-32x32.png',  sizes: '32x32',  type: 'image/png' },
      { url: '/icons/icon-96x96.png',  sizes: '96x96',  type: 'image/png' },
      { url: '/icons/icon-192x192.png',sizes: '192x192',type: 'image/png' },
    ],
    shortcut: '/favicon.ico',
    apple:    '/icons/apple-touch-icon.png',
  },

  // Robots
  robots: {
    index:  true,
    follow: true,
    googleBot: { index: true, follow: true, 'max-image-preview': 'large' },
  },
};

// ── Viewport ─────────────────────────────────────────────────────────────────
export const viewport: Viewport = {
  width:              'device-width',
  initialScale:       1,
  maximumScale:       5,      // Autoriser le zoom (WCAG 1.4.4)
  userScalable:       true,   // Ne jamais bloquer le zoom
  themeColor:         [
    { media: '(prefers-color-scheme: light)', color: '#ffffff' },
    { media: '(prefers-color-scheme: dark)',  color: '#0f172a' },
  ],
};

// ── Génération des paramètres statiques pour les locales ──────────────────────
export function generateStaticParams() {
  return locales.map((locale) => ({ locale }));
}

// ── Layout racine ─────────────────────────────────────────────────────────────
export default function RootLayout({
  children,
  params: { locale },
}: {
  children: React.ReactNode;
  params:   { locale: string };
}) {
  // Messages i18n pour le client
  const messages = useMessages();

  return (
    <html
      lang={locale}
      dir="ltr"
      className={`${geistSans.variable} ${geistMono.variable}`}
      suppressHydrationWarning // Requis par next-themes
    >
      <head>
        {/* Preconnect pour les ressources critiques */}
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossOrigin="anonymous" />

        {/* Enregistrement du Service Worker */}
        <script
          dangerouslySetInnerHTML={{
            __html: `
              if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                  navigator.serviceWorker.register('/sw.js').catch(console.error);
                });
              }
            `,
          }}
        />
      </head>
      <body className="min-h-screen bg-white dark:bg-gray-950 text-gray-900 dark:text-gray-100 antialiased">
        <ThemeProvider>
          <NextIntlClientProvider locale={locale} messages={messages}>
            <ToastProvider>

              {/* Skip link : premier élément tabbable (WCAG 2.4.1) */}
              <SkipLink />

              {/* Bannière hors ligne */}
              <OfflineBanner />

              {/* Contenu principal */}
              <main id="main-content" tabIndex={-1}>
                {children}
              </main>

              {/* Invite d'installation PWA */}
              <PWAInstallPrompt />

            </ToastProvider>
          </NextIntlClientProvider>
        </ThemeProvider>
      </body>
    </html>
  );
}


// ── Metadata dynamique pour les pages de biens (SEO par bien) ─────────────────
// À utiliser dans app/[locale]/biens/[slug]/page.tsx

export async function generatePropertyMetadata(property: {
  title:       string;
  description: string;
  city:        string;
  price:       number;
  currency:    string;
  listing_type:'sale' | 'rent';
  cover_image_url: string | null;
  slug:        string;
}): Promise<Metadata> {
  const typeLabel   = property.listing_type === 'sale' ? 'à vendre' : 'à louer';
  const priceFormat = new Intl.NumberFormat('fr-FR').format(property.price);

  return {
    title:       `${property.title} ${typeLabel} à ${property.city} — ${priceFormat} ${property.currency}`,
    description: property.description.slice(0, 160),
    openGraph: {
      title:    `${property.title} ${typeLabel} à ${property.city}`,
      description: property.description.slice(0, 200),
      images:   property.cover_image_url
        ? [{ url: property.cover_image_url, width: 1200, height: 630, alt: property.title }]
        : [],
      url:      `/biens/${property.slug}`,
      type:     'article',
    },
    // Schema.org JSON-LD pour Google
    other: {
      'application-ld+json': JSON.stringify({
        '@context':   'https://schema.org',
        '@type':      'RealEstateListing',
        name:         property.title,
        description:  property.description,
        url:          `${process.env.NEXT_PUBLIC_APP_URL}/biens/${property.slug}`,
        image:        property.cover_image_url,
        price:        property.price,
        priceCurrency: property.currency,
        address: {
          '@type':          'PostalAddress',
          addressLocality:  property.city,
          addressCountry:   'CM',
        },
      }),
    },
  };
}
