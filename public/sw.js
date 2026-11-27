const SHELL_CACHE = 'jonathan-shop-v3';
const PAGE_CACHE = 'jonathan-shop-pages-v2';
const SHELL = ['/offline.html', '/offline-pos.js', '/css/app.css', '/app.js', '/pos.js', '/manifest.webmanifest', '/icon-192.png', '/icon-512.png', '/apple-touch-icon.png', '/images/logo-full.png', '/images/logo-mark.png'];

self.addEventListener('install', event => event.waitUntil(
    caches.open(SHELL_CACHE).then(cache => cache.addAll(SHELL)).then(() => self.skipWaiting())
));

self.addEventListener('activate', event => event.waitUntil((async () => {
    const keys = await caches.keys();
    await Promise.all(keys.filter(key => ![SHELL_CACHE, PAGE_CACHE].includes(key)).map(key => caches.delete(key)));
    await self.clients.claim();
})()));

self.addEventListener('message', event => {
    if (event.data?.type !== 'CACHE_PAGES' || !Array.isArray(event.data.urls)) return;
    event.waitUntil((async () => {
        const cache = await caches.open(PAGE_CACHE);
        for (const path of event.data.urls) {
            try {
                const url = new URL(path, self.location.origin);
                if (url.origin !== self.location.origin) continue;
                const response = await fetch(url.href, { credentials: 'include', headers: { Accept: 'text/html' } });
                if (!response.ok || !response.headers.get('content-type')?.includes('text/html') || new URL(response.url).pathname === '/connexion') continue;
                await cache.put(url.href, response);
            } catch (_) { /* Une page indisponible ne bloque pas la mise en cache des autres. */ }
        }
    })());
});

self.addEventListener('sync', event => {
    if (event.tag === 'jonathan-shop-actions') event.waitUntil(syncOfflineActions());
});

async function syncOfflineActions() {
    const database = await new Promise((resolve, reject) => {
        const request = indexedDB.open('jonathan-shop', 3);
        request.onupgradeneeded = () => {
            if (!request.result.objectStoreNames.contains('sales')) request.result.createObjectStore('sales', { keyPath: 'uuid' });
            if (!request.result.objectStoreNames.contains('products')) request.result.createObjectStore('products', { keyPath: 'id' });
            if (!request.result.objectStoreNames.contains('actions')) request.result.createObjectStore('actions', { keyPath: 'id' });
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
    const actions = await new Promise((resolve, reject) => {
        const request = database.transaction('actions', 'readonly').objectStore('actions').getAll();
        request.onsuccess = () => resolve(request.result.filter(action => action.status === 'pending').sort((a, b) => a.createdAt - b.createdAt));
        request.onerror = () => reject(request.error);
    });
    for (const action of actions) {
        const isSale = action.type === 'sale';
        const body = isSale ? JSON.stringify(action.data) : new FormData();
        if (!isSale) for (const [key, value] of action.entries) body.append(key, value);
        if (!action.csrf) break;
        try {
            const response = await fetch(action.url, {
                method: action.method, body, credentials: 'include', redirect: 'follow',
                headers: { Accept: 'application/json', ...(isSale ? { 'Content-Type': 'application/json' } : {}), 'X-CSRF-TOKEN': action.csrf, 'X-Offline-Action-Id': action.id, 'X-Offline-User-Id': String(action.userId) },
            });
            if (new URL(response.url).pathname === '/connexion' || [401, 403, 419].includes(response.status)) break;
            if (response.ok) {
                await new Promise((resolve, reject) => {
                    const tx = database.transaction('actions', 'readwrite');
                    tx.objectStore('actions').delete(action.id);
                    tx.oncomplete = resolve; tx.onerror = () => reject(tx.error);
                });
            } else {
                action.status = 'failed';
                action.error = `Le serveur a répondu ${response.status}.`;
                await new Promise((resolve, reject) => {
                    const tx = database.transaction('actions', 'readwrite');
                    tx.objectStore('actions').put(action);
                    tx.oncomplete = resolve; tx.onerror = () => reject(tx.error);
                });
                break;
            }
        } catch (_) { break; }
    }
}

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.method === 'POST' && ['/deconnexion', '/connexion'].includes(url.pathname)) {
        event.respondWith(fetch(request).then(async response => {
            if (response.ok || response.redirected) await caches.delete(PAGE_CACHE);
            return response;
        }));
        return;
    }
    if (request.method !== 'GET') return;

    event.respondWith((async () => {
        try {
            const response = await fetch(request);
            if (response.ok && request.mode === 'navigate' && new URL(response.url).pathname !== '/connexion') {
                const cache = await caches.open(PAGE_CACHE);
                await cache.put(request, response.clone());
            } else if (response.ok && ['style', 'script', 'image'].includes(request.destination)) {
                const cache = await caches.open(SHELL_CACHE);
                await cache.put(request, response.clone());
            }
            return response;
        } catch (_) {
            return (await caches.match(request)) || (request.mode === 'navigate' ? (await caches.match('/offline.html')) : Response.error());
        }
    })());
});
