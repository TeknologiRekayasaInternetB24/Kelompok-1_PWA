const CACHE_NAME = 'adzra-camping-v1';
const STATIC_ASSETS = [
    '/manifest.json',
    '/favicon.ico',
    '/images/brand/favicon-32.png',
    '/images/brand/apple-touch-icon.png',
    '/images/brand/logo-192.png',
    '/images/brand/logo-512.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);
    if (url.origin !== location.origin || url.pathname.startsWith('/admin') || url.pathname.startsWith('/livewire')) {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response && response.status === 200 && /\.(png|jpg|jpeg|webp|svg|css|js|woff2?)$/i.test(url.pathname)) {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(event.request, responseClone));
                }
                return response;
            })
            .catch(() => caches.match(event.request))
    );
});