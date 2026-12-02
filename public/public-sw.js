// Only generic offline text is persisted. Never store public live data, forms or private pages.
const CACHE = 'afiidah-public-offline-v2';
const OFFLINE = ['/ar/offline', '/en/offline', '/fr/offline'];
self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(OFFLINE)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('afiidah-public-offline-') && key !== CACHE).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin || event.request.method !== 'GET' || event.request.mode !== 'navigate') return;
    if (!/^\/(ar|en|fr)(?:\/(?:programs(?:\/[^/]+)?|pricing|about|methodology|children|teachers|faq|contact|placement|verify(?:\/[A-Z0-9]{32})?|policies\/[a-z-]+))?\/?$/.test(url.pathname)) return;
    const locale = url.pathname.split('/')[1];
    event.respondWith(fetch(event.request).catch(() => caches.match('/' + locale + '/offline')));
});
