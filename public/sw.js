/**
 * Sign Cilik — Laravel-Safe Service Worker
 *
 * Strategy:
 * - Pre-caches /offline.html, PWA icons, and /site.webmanifest.
 * - Never intercepts non-GET, cross-origin, media range requests, or auth/API/AI/TTS/portal routes.
 * - Navigations: Network-first with /offline.html fallback.
 * - Static assets (/css/, /js/, /fonts/, /media/brand|icons|avatars/): Stale-while-revalidate.
 */

const CACHE_NAME = 'signcilik-pwa-v1';

const PRECACHE_URLS = [
    '/offline.html',
    '/icon-192.png',
    '/icon-512.png',
    '/site.webmanifest',
];

const BYPASS_PREFIXES = [
    '/login',
    '/logout',
    '/register',
    '/student/login',
    '/admin',
    '/guardian',
    '/api',
    '/tts',
    '/ai',
];

const STATIC_PREFIXES = [
    '/css/',
    '/js/',
    '/fonts/',
    '/media/brand/',
    '/media/icons/',
    '/media/avatars/',
];

const MEDIA_EXT_RE = /\.(mp4|mp3|webm|ogg|wav|m4a)(\?|$)/i;

function matchesPrefix(pathname, prefixes) {
    return prefixes.some((prefix) => {
        if (prefix.endsWith('/')) {
            return pathname.startsWith(prefix);
        }
        return pathname === prefix || pathname.startsWith(prefix + '/');
    });
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Never intercept non-GET methods (preserves CSRF, POST/PUT/DELETE forms & APIs)
    if (request.method !== 'GET') return;

    // Never intercept Range requests (prevents breaking Safari video/audio streaming)
    if (request.headers.has('range')) return;

    const url = new URL(request.url);

    // Same-origin only
    if (url.origin !== self.location.origin) return;

    // Skip auth, admin, guardian, API, TTS, and AI endpoints completely
    if (matchesPrefix(url.pathname, BYPASS_PREFIXES)) return;

    // Skip large audio/video files
    if (MEDIA_EXT_RE.test(url.pathname)) return;

    // 1. Page navigations: Network-first, falling back to /offline.html when offline
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    // 2. Same-origin static assets: Stale-while-revalidate
    if (matchesPrefix(url.pathname, STATIC_PREFIXES)) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(request).then((cached) => {
                    const networkFetch = fetch(request)
                        .then((response) => {
                            if (response && response.ok && response.type === 'basic') {
                                cache.put(request, response.clone()).catch(() => {});
                            }
                            return response;
                        })
                        .catch(() => cached);

                    return cached || networkFetch;
                })
            )
        );
    }
});
