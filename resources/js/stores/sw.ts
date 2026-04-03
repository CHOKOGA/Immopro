/**
 * Service Worker — ImmoAfrica PWA
 * Stratégies de cache avec Workbox pour une expérience offline robuste.
 * Adapté aux contraintes réseau du marché africain (connexion lente / intermittente).
 *
 * Installation : npm install next-pwa workbox-window
 * Configuration dans next.config.js (voir bas du fichier)
 */

import { clientsClaim } from 'workbox-core';
import {
  cleanupOutdatedCaches,
  createHandlerBoundToURL,
  precacheAndRoute,
} from 'workbox-precaching';
import {
  CacheFirst,
  NetworkFirst,
  StaleWhileRevalidate,
} from 'workbox-strategies';
import { registerRoute } from 'workbox-routing';
import { ExpirationPlugin } from 'workbox-expiration';
import { CacheableResponsePlugin } from 'workbox-cacheable-response';

declare let self: ServiceWorkerGlobalScope;

// Prendre le contrôle immédiatement (sans attendre rechargement)
clientsClaim();

// Précache des assets statiques générés par Next.js (injecté au build)
precacheAndRoute(self.__WB_MANIFEST);

// Nettoyer les anciens caches obsolètes
cleanupOutdatedCaches();

// ── Navigation : App Shell (SPA fallback) ─────────────────────────────────────
// Toutes les navigations vers des pages non précachées → servir index.html en cache
registerRoute(
  ({ request }) => request.mode === 'navigate',
  createHandlerBoundToURL('/index.html')
);

// ── Stratégie 1 : Cache First — Assets statiques (images, fonts, CSS, JS) ────
// Durée de vie longue, parfait pour les assets versionnés
registerRoute(
  ({ request }) =>
    request.destination === 'image' ||
    request.destination === 'font'  ||
    request.destination === 'style' ||
    request.destination === 'script',
  new CacheFirst({
    cacheName: 'static-assets-v1',
    plugins: [
      new CacheableResponsePlugin({ statuses: [0, 200] }),
      new ExpirationPlugin({
        maxEntries:     100,
        maxAgeSeconds:  30 * 24 * 60 * 60, // 30 jours
        purgeOnQuotaError: true,
      }),
    ],
  })
);

// ── Stratégie 2 : Stale While Revalidate — Photos des biens S3 ───────────────
// Sert immédiatement depuis le cache + met à jour en arrière-plan
// Idéal pour les images qui changent peu mais doivent rester fraîches
registerRoute(
  ({ url }) =>
    url.hostname.endsWith('.s3.amazonaws.com') ||
    url.hostname.endsWith('.cloudfront.net'),
  new StaleWhileRevalidate({
    cacheName: 'property-images-v1',
    plugins: [
      new CacheableResponsePlugin({ statuses: [0, 200] }),
      new ExpirationPlugin({
        maxEntries:    200,
        maxAgeSeconds: 7 * 24 * 60 * 60, // 7 jours
        purgeOnQuotaError: true,
      }),
    ],
  })
);

// ── Stratégie 3 : Network First — API calls ───────────────────────────────────
// Toujours essayer le réseau d'abord ; en cas d'échec → cache (1h)
// Crucial pour les marchés africains avec réseau instable
registerRoute(
  ({ url }) => url.pathname.startsWith('/api/v1/'),
  new NetworkFirst({
    cacheName: 'api-cache-v1',
    networkTimeoutSeconds: 10, // timeout 10s (EDGE/3G lent)
    plugins: [
      new CacheableResponsePlugin({ statuses: [0, 200] }),
      new ExpirationPlugin({
        maxEntries:    50,
        maxAgeSeconds: 1 * 60 * 60, // 1 heure
      }),
    ],
  })
);

// ── Stratégie 4 : Cache First — Google Fonts ─────────────────────────────────
registerRoute(
  ({ url }) =>
    url.origin === 'https://fonts.googleapis.com' ||
    url.origin === 'https://fonts.gstatic.com',
  new CacheFirst({
    cacheName: 'google-fonts-v1',
    plugins: [
      new CacheableResponsePlugin({ statuses: [0, 200] }),
      new ExpirationPlugin({ maxAgeSeconds: 365 * 24 * 60 * 60 }),
    ],
  })
);

// ── Notification push (si implémenté ultérieurement) ─────────────────────────
self.addEventListener('push', (event) => {
  const data = event.data?.json() ?? {};
  const title   = data.title ?? 'ImmoAfrica';
  const options = {
    body:    data.body ?? 'Vous avez une nouvelle notification.',
    icon:    '/icons/icon-192x192.png',
    badge:   '/icons/badge-72x72.png',
    tag:     data.tag ?? 'default',
    data:    { url: data.url ?? '/' },
    actions: data.actions ?? [],
    vibrate: [200, 100, 200],
  };
  event.waitUntil(self.registration.showNotification(title, options));
});

// ── Clic sur notification → ouvrir l'URL cible ───────────────────────────────
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = event.notification.data?.url ?? '/';

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      const existing = clients.find((c) => c.url === targetUrl);
      if (existing) return existing.focus();
      return self.clients.openWindow(targetUrl);
    })
  );
});

// ── Background sync — retry des formulaires hors ligne ───────────────────────
self.addEventListener('sync', (event) => {
  if (event.tag === 'sync-offline-actions') {
    event.waitUntil(syncOfflineActions());
  }
});

async function syncOfflineActions(): Promise<void> {
  // Récupérer les actions en attente depuis IndexedDB et les renvoyer
  // (à implémenter selon les besoins spécifiques)
  console.log('[SW] Background sync : envoi des actions hors ligne...');
}

/*
 * ── Configuration next.config.js ──────────────────────────────────────────────
 *
 * const withPWA = require('next-pwa')({
 *   dest: 'public',
 *   register: true,
 *   skipWaiting: true,
 *   disable: process.env.NODE_ENV === 'development',
 *   runtimeCaching: [], // configuré ci-dessus via workbox-routing
 *   buildExcludes: [/middleware-manifest.json$/],
 *   fallbacks: {
 *     document: '/offline',   // Page offline dédiée
 *     image:    '/icons/offline-image.png',
 *   },
 * });
 *
 * module.exports = withPWA({ ... vos options Next.js ... });
 */
