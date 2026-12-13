/*
 * Service worker: makes the site installable and fast on weak mobile data.
 *
 * It never stores HTML pages (they contain signed-in members' contact details),
 * only static assets and listing photos. Offline navigations get /offline.html.
 */
const VERSION = 'v2';
const STATIC = `static-${VERSION}`;
const PHOTOS = `photos-${VERSION}`;
const PRECACHE = ['/offline.html', '/favicon.svg', '/icons/icon-192.png', '/icons/icon-512.png'];
const MAX_PHOTOS = 120;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => ![STATIC, PHOTOS].includes(k)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

async function trim(cacheName, max) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    if (keys.length > max) await Promise.all(keys.slice(0, keys.length - max).map((k) => cache.delete(k)));
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;
    if (/^\/(admin|livewire|api)\b/.test(url.pathname)) return;

    // Pages: always the network; a friendly offline page when it fails.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Fingerprinted build assets, icons, images: cache first.
    if (/^\/(build\/assets|icons|images)\//.test(url.pathname) || url.pathname === '/favicon.svg') {
        event.respondWith(
            caches.match(request).then((hit) => hit || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(STATIC).then((cache) => cache.put(request, copy));
                }
                return response;
            })),
        );
        return;
    }

    // Listing photos: show the cached copy immediately, refresh in the background.
    if (url.pathname.startsWith('/storage/')) {
        event.respondWith(
            caches.open(PHOTOS).then(async (cache) => {
                const hit = await cache.match(request);
                const network = fetch(request).then((response) => {
                    if (response.ok) {
                        cache.put(request, response.clone()).then(() => trim(PHOTOS, MAX_PHOTOS));
                    }
                    return response;
                }).catch(() => hit);
                return hit || network;
            }),
        );
    }
});
