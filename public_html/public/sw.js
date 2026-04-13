// ERParts Service Worker — cache apenas de assets estáticos
const CACHE_NAME   = 'erparts-assets-v2';

const ASSETS_ESTATICOS = [
    '/css/erparts.css',
    '/js/erparts.js',
    '/manifest.json',
];

// Instala e pré-carrega apenas assets estáticos
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(ASSETS_ESTATICOS))
            .then(() => self.skipWaiting())
    );
});

// Ativa e limpa caches antigos
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(
                keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

// ESTRATÉGIA:
// - Arquivos estáticos (css/js/fontes/imagens): cache-first
// - TUDO MAIS (HTML, JSON, API): sempre vai ao servidor (network-only)
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);

    // Ignora requisições não-GET
    if (event.request.method !== 'GET') return;

    // Ignora requisições externas (Google Fonts, CDN, etc)
    if (url.origin !== self.location.origin) return;

    // Assets estáticos: cache-first
    const isAsset = url.pathname.match(/\.(css|js|woff2?|ttf|eot|png|jpg|jpeg|svg|webp|ico)$/);

    if (isAsset) {
        event.respondWith(
            caches.match(event.request).then(cached => {
                if (cached) return cached;
                return fetch(event.request).then(response => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // HTML e API: SEMPRE vai ao servidor, nunca usa cache
    // Isso garante que /produtos/1/dados-modal sempre retorna dados frescos
    event.respondWith(fetch(event.request));
});

// ── Push Notifications ────────────────────────────────────────────────────────
self.addEventListener('push', event => {
    if (!event.data) return;

    let data = {};
    try { data = event.data.json(); } catch(e) { data = { title: 'ERParts', body: event.data.text() }; }

    const options = {
        body:    data.body  ?? '',
        icon:    data.icon  ?? '/icons/icon-192.png',
        badge:   data.badge ?? '/icons/icon-72.png',
        data:    { url: data.url ?? '/' },
        vibrate: [200, 100, 200],
        requireInteraction: false,
    };

    event.waitUntil(
        self.registration.showNotification(data.title ?? 'ERParts', options)
    );
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = event.notification.data?.url ?? '/';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
            for (const client of list) {
                if (client.url.includes(self.location.origin) && 'focus' in client) {
                    client.navigate(url);
                    return client.focus();
                }
            }
            if (clients.openWindow) return clients.openWindow(url);
        })
    );
});
