const CACHE = 'remarket-shell-v1';
const SHELL = ['/home', '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png'];

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE);
    await cache.addAll(SHELL);
    try {
      const manifest = await fetch('/build/manifest.json').then((response) => response.json());
      const seen = new Set();
      const files = [];
      const collect = (entry) => {
        if (!entry || seen.has(entry.file)) return;
        seen.add(entry.file);
        files.push(`/build/${entry.file}`);
        for (const file of entry.css || []) files.push(`/build/${file}`);
        for (const dependency of entry.imports || []) collect(manifest[dependency]);
        for (const dependency of entry.dynamicImports || []) collect(manifest[dependency]);
      };
      collect(manifest['resources/js/app.js']);
      collect(manifest['resources/css/app.css']);
      await cache.addAll([...new Set(files)]);
    } catch {
      // Development mode can use Vite's hot server without a build manifest.
    }
  })());
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))));
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);
  if (request.method !== 'GET' || url.origin !== self.location.origin || url.pathname.startsWith('/api/')) return;
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('/home')));
    return;
  }
  event.respondWith(fetch(request).then((response) => {
    if (response.ok) caches.open(CACHE).then((cache) => cache.put(request, response.clone()));
    return response;
  }).catch(() => caches.match(request)));
});
