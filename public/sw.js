/*
 * COGNITIVE X service worker.
 * - Static build assets (/build/*, icons, fonts): cache-first (they are content-hashed).
 * - Page navigations: network-first; the last successful copy of each page is kept so an open
 *   training session can be reopened offline; otherwise /offline.html.
 * - Inertia XHR, API and all non-GET requests: network only (answers are queued in IndexedDB by the app).
 * Never caches responses for other origins or authenticated JSON.
 * A new version waits (no automatic skipWaiting) until the page asks for it after the learner accepts the
 * «Actualizar» prompt, so a session or an evaluation is never switched mid-way.
 */
// Build id from the registration URL (/sw.js?v=<build>): each deploy gets its own caches.
const VERSION = `cx-${new URL(self.location.href).searchParams.get('v') || 'dev'}`;
const STATIC_CACHE = `${VERSION}-static`;
const PAGE_CACHE = `${VERSION}-pages`;
const PRECACHE = [
    '/offline.html',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/favicon.svg',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((k) => !k.startsWith(VERSION))
                        .map((k) => caches.delete(k)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    // Logout: forget cached pages so nothing personal stays on a shared device.
    if (event.data === 'clear-pages') {
        event.waitUntil(caches.delete(PAGE_CACHE));
    }
    if (event.data === 'skip-waiting') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }
    if (
        request.headers.get('X-Inertia') ||
        request.headers.get('Accept')?.includes('application/json')
    ) {
        return;
    }

    if (
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/fonts/')
    ) {
        event.respondWith(
            caches.match(request).then(
                (hit) =>
                    hit ||
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches
                                .open(STATIC_CACHE)
                                .then((cache) => cache.put(request, copy));
                        }

                        return response;
                    }),
            ),
        );

        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    // Only keep training-session and evaluation-run pages (needed to resume offline), and only successful ones.
                    if (
                        response.ok &&
                        (url.pathname.startsWith('/train/sessions/') ||
                            /^\/evaluation\/[^/]+\/run$/.test(url.pathname))
                    ) {
                        const copy = response.clone();
                        caches
                            .open(PAGE_CACHE)
                            .then((cache) => cache.put(request, copy));
                    }

                    return response;
                })
                .catch(() =>
                    caches
                        .match(request, { cacheName: PAGE_CACHE })
                        .then((hit) => hit || caches.match('/offline.html')),
                ),
        );
    }
});
