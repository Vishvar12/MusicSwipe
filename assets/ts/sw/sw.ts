// Mode hors ligne : fichiers du site et pochettes gardés en mémoire, page de secours sinon.
// Les pages privées ne sont jamais enregistrées ici (voir assets/js/offline.js) ; les extraits et l'API passent toujours par le réseau.
const SHELL = 'ms-shell-v2';
const COVERS = 'ms-covers-v1';
const PRIVATE = 'ms-private';
const MAX_COVERS = 150;
const PRECACHE = ['offline.html', 'assets/css/tokens.css', 'assets/css/base.css', 'assets/css/components.css', 'assets/css/pages.css', 'assets/img/icon-192.png'];

(self as unknown as ServiceWorkerGlobalScope).addEventListener('install', (event: ExtendableEvent) => {
    event.waitUntil(caches.open(SHELL)
        .then((cache) => cache.addAll(PRECACHE.map((path) => new Request(path, { cache: 'reload' }))))
        .then(() => (self as unknown as ServiceWorkerGlobalScope).skipWaiting()));
});

(self as unknown as ServiceWorkerGlobalScope).addEventListener('activate', (event: ExtendableEvent) => {
    event.waitUntil(caches.keys()
        .then((keys) => Promise.all(keys.filter((key) => key.startsWith('ms-') && ![SHELL, COVERS, PRIVATE].includes(key)).map((key) => caches.delete(key))))
        .then(() => (self as unknown as ServiceWorkerGlobalScope).clients.claim()));
});

// Une seule version gardée par fichier (?v= change à chaque modification)
const saveAsset = async (request, response) => {
    const cache = await caches.open(SHELL);
    const path = new URL(request.url).pathname;
    for (const key of await cache.keys()) {
        if (new URL(key.url).pathname === path && new URL(key.url).search && key.url !== request.url && path.includes('/assets/')) {
            await cache.delete(key);
        }
    }
    await cache.put(request, response);
};

const fromShell = async (request) => {
    const cache = await caches.open(SHELL);
    const versioned = new URL(request.url).search !== '';
    const exact = await cache.match(request);
    if (exact && versioned) {
        return exact;
    }
    try {
        const response = await fetch(request);
        if (response.ok) {
            await saveAsset(request, response.clone());
        }
        return response;
    } catch (error) {
        const saved = exact ?? await cache.match(request, { ignoreSearch: true });
        if (saved) {
            return saved;
        }
        throw error;
    }
};

const fromCovers = async (request) => {
    const cache = await caches.open(COVERS);
    const saved = await cache.match(request.url);
    if (saved) {
        return saved;
    }
    const response = await fetch(request.url, { mode: 'cors', credentials: 'omit' });
    if (response.ok) {
        await cache.put(request.url, response.clone());
        const keys = await cache.keys();
        await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_COVERS)).map((key) => cache.delete(key)));
    }
    return response;
};

const page = async (request) => {
    try {
        return await fetch(request);
    } catch {
        const saved = await (await caches.open(PRIVATE)).match(request);
        return saved ?? await (await caches.open(SHELL)).match('offline.html') ?? Response.error();
    }
};

(self as unknown as ServiceWorkerGlobalScope).addEventListener('fetch', (event: FetchEvent) => {
    const { request } = event;
    if (request.method !== 'GET') {
        return;
    }
    const url = new URL(request.url);
    if (request.mode === 'navigate' && url.origin === self.location.origin) {
        event.respondWith(page(request));
    } else if (url.origin === self.location.origin && url.pathname.includes('/assets/')) {
        event.respondWith(fromShell(request));
    } else if (request.destination === 'image' && url.hostname.endsWith('.dzcdn.net')) {
        event.respondWith(fromCovers(request));
    }
});
