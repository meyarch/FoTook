const CACHE_NAME = 'fotook-static-v1';
const OFFLINE_PAGE = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.add(OFFLINE_PAGE)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key.startsWith('fotook-static-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key)),
        )).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin
        || url.pathname.endsWith('/state')
        || url.pathname.includes('/bookings/')
        || request.method !== 'GET') return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(async () => {
            const offline = await caches.match(OFFLINE_PAGE);
            return offline || Response.error();
        }));
        return;
    }

    const isStaticAsset = ['style', 'script', 'image', 'font'].includes(request.destination)
        && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/'));

    if (!isStaticAsset) return;

    event.respondWith(caches.open(CACHE_NAME).then(async (cache) => {
        const cached = await cache.match(request);
        const update = fetch(request).then((response) => {
            if (response.ok) cache.put(request, response.clone());
            return response;
        }).catch(() => cached || Response.error());
        return cached || update;
    }));
});
