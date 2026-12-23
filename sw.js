const prefix = 'bloodsave:' + self.registration.scope + ':';
const cacheName = prefix + 'v1';
const offline = new URL('offline.html', self.registration.scope).href;
const files = ['offline.html', 'assets/pwa/icon-180.png', 'assets/pwa/icon-192.png', 'assets/pwa/icon-512.png'];

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.addAll(files)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key.startsWith(prefix) && key !== cacheName) await caches.delete(key);
        }
        await self.clients.claim();
    })());
});

// No runtime caching or replay of donor data, API responses, or submissions.
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.mode !== 'navigate' || request.method !== 'GET') return;
    const url = new URL(request.url);
    if (!url.href.startsWith(self.registration.scope) || url.pathname.includes('/api/')) return;
    event.respondWith(fetch(request).catch(async () => {
        const page = await caches.match(offline, {cacheName});
        if (!page) return Response.error();
        return new Response(page.body, {status: 503, headers: {
            'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store'
        }});
    }));
});
