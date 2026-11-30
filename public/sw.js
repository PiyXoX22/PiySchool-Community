const CACHE_NAME = 'piyschool-cache-v1';
const OFFLINE_URL = '/offline';

const URLS_TO_CACHE = [
    '/',
    '/login',
    '/offline',
    '/assets/logo.png',
    '/manifest.json'
];

// Install Event: Initialize Cache & Precache Assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log('[PiySchool SW] Precaching core assets');
            return cache.addAll(URLS_TO_CACHE);
        })
    );
});

// Activate Event: Cleanup Old Caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        console.log('[PiySchool SW] Clearing old cache:', cacheName);
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
});

// Fetch Event: Network First, Fallback to Cache offline
self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(async () => {
                // Return offline page if we are offline and it's a navigation request
                const cache = await caches.open(CACHE_NAME);
                return await cache.match(OFFLINE_URL);
            })
        );
    } else {
        // Cache-First strategy for static assets (images, css, js)
        event.respondWith(
            caches.match(event.request).then((response) => {
                return response || fetch(event.request);
            })
        );
    }
});
