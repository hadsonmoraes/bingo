const CACHE_NAME = 'bingo-pwa-v2';
const OFFLINE_URL = '/offline.html';
const APP_SHELL = [
  OFFLINE_URL,
  '/manifest.webmanifest',
  '/icons/icon.svg',
];

// Padrões de URLs para cache stale-while-revalidate
const STALE_WHILE_REVALIDATE_PATTERNS = [
  /\/games\/[^/]+\/state$/,
  /\/games\/[^/]+\/card\/[^/]+\/state$/,
];

// Padrões de URLs para cache-first (assets imutáveis)
const CACHE_FIRST_PATTERNS = [
  /\/icons\//,
  /\/build\/assets\//,
  /\/qr\//,
  /\/barcode\//,
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)),
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
      ))
      .then(() => self.clients.claim()),
  );
});

function isStaleWhileRevalidate(url) {
  return STALE_WHILE_REVALIDATE_PATTERNS.some((pattern) => pattern.test(url.pathname));
}

function isCacheFirst(url) {
  return CACHE_FIRST_PATTERNS.some((pattern) => pattern.test(url.pathname));
}

self.addEventListener('fetch', (event) => {
  const request = event.request;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  // Navegação pública (tela e cartela) - network-first com fallback offline
  if (request.mode === 'navigate') {
    const publicNavigation = /\/games\/[^/]+\/(?:screen|card\/[^/]+)/.test(url.pathname);
    if (!publicNavigation) {
      event.respondWith(fetch(request).catch(async () => caches.match(OFFLINE_URL)));
      return;
    }

    event.respondWith(
      fetch(request)
        .then((response) => {
          if (response.ok) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
          }
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(request);
          if (cached) {
            return cached;
          }
          return caches.match(OFFLINE_URL);
        }),
    );
    return;
  }

  // Stale-while-revalidate para endpoints de estado (polling)
  if (isStaleWhileRevalidate(url)) {
    event.respondWith(
      caches.open(CACHE_NAME).then(async (cache) => {
        const cached = await cache.match(request);
        const fetchPromise = fetch(request).then((response) => {
          if (response.ok) {
            cache.put(request, response.clone());
          }
          return response;
        }).catch(() => cached);
        return cached || fetchPromise;
      }),
    );
    return;
  }

  // Cache-first para assets imutáveis (QR codes, barcodes, build assets)
  if (isCacheFirst(url)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          return cached;
        }
        return fetch(request).then((response) => {
          if (response.ok && response.type === 'basic') {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
          }
          return response;
        });
      }),
    );
    return;
  }

  // Default: network-first com fallback ao cache
  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) {
        return cached;
      }
      return fetch(request).then((response) => {
        if (response.ok && response.type === 'basic') {
          const copy = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
        }
        return response;
      });
    }),
  );
});
