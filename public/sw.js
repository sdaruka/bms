importScripts('https://storage.googleapis.com/workbox-cdn/releases/6.4.1/workbox-sw.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.22.2/firebase-messaging-compat.js');

// --------------------------------------------------------------------------------
// 1. Firebase Cloud Messaging (FCM) Initialization
// --------------------------------------------------------------------------------
try {
    firebase.initializeApp({
        apiKey: "AIzaSyBPssJPHm4knXylMEuAHFT73nBFv6RYakw",
        authDomain: "btms-76c04.firebaseapp.com",
        projectId: "btms-76c04",
        storageBucket: "btms-76c04.firebasestorage.app",
        messagingSenderId: "904869945123",
        appId: "1:904869945123:web:eb552fd8d16d552c38f696"
    });

    const messaging = firebase.messaging();

    messaging.onBackgroundMessage((payload) => {
        const notificationTitle = payload.notification.title || 'New Message';
        const notificationOptions = {
            body: payload.notification.body || 'You have a new notification.',
            icon: 'images/logo.png',
            data: payload.data
        };
        self.registration.showNotification(notificationTitle, notificationOptions);
    });

    self.addEventListener('notificationclick', (event) => {
        event.notification.close();
        const clickActionUrl = event.notification.data ? event.notification.data.click_action : null;
        if (clickActionUrl) {
            event.waitUntil(clients.openWindow(clickActionUrl));
        }
    });
} catch (e) {
    console.error("Firebase initialization error:", e);
}

// --------------------------------------------------------------------------------
// 2. Workbox Configuration & Caching Strategies
// --------------------------------------------------------------------------------

// Cache Name Constants
const CACHE_NAMES = {
    static: 'btms-static-v1',
    images: 'btms-images-v1',
    api: 'btms-api-v1',
    pages: 'btms-pages-v1'
};

if (workbox) {
    // console.log('[SW] Workbox loaded successfully');

    const { registerRoute, setCatchHandler } = workbox.routing;
    const { CacheFirst, StaleWhileRevalidate, NetworkFirst } = workbox.strategies;
    const { ExpirationPlugin } = workbox.expiration;
    const { CacheableResponsePlugin } = workbox.cacheableResponse;


    // Pre-cache core shell assets
    workbox.precaching.precacheAndRoute([
        { url: 'offline.html', revision: '1' },
        { url: 'images/logo.png', revision: '1' },
        { url: 'manifest.json', revision: '1' }
    ]);

    // Cache CSS and JS (Cache-First)
    registerRoute(
        ({ request }) => request.destination === 'style' || request.destination === 'script',
        new CacheFirst({
            cacheName: CACHE_NAMES.static,
            plugins: [
                new CacheableResponsePlugin({ statuses: [0, 200] }),
                new ExpirationPlugin({ maxAgeSeconds: 30 * 24 * 60 * 60 }) // 30 Days
            ]
        })
    );

    // Cache Images (Cache-First)
    registerRoute(
        ({ request }) => request.destination === 'image',
        new CacheFirst({
            cacheName: CACHE_NAMES.images,
            plugins: [
                new ExpirationPlugin({
                    maxEntries: 60,
                    maxAgeSeconds: 30 * 24 * 60 * 60 // 30 Days
                })
            ]
        })
    );

    // Cache API Calls (Stale-While-Revalidate)
    registerRoute(
        ({ url }) => url.pathname.includes('/api/'),
        new StaleWhileRevalidate({
            cacheName: CACHE_NAMES.api,
            plugins: [
                new CacheableResponsePlugin({ statuses: [0, 200] })
            ]
        })
    );

    // Navigation Requests (Network-First with Offline Fallback)
    registerRoute(
        ({ request }) => request.mode === 'navigate',
        new NetworkFirst({
            cacheName: CACHE_NAMES.pages,
            plugins: [
                new CacheableResponsePlugin({ statuses: [0, 200] })
            ]
        })
    );

    // Offline Fallback Handler
    setCatchHandler(({ event }) => {
        if (event.request.mode === 'navigate') {
            return workbox.precaching.matchPrecache('offline.html');
        }
        return Response.error();
    });

} else {
    console.error('[SW] Workbox failed to load');
}

// --------------------------------------------------------------------------------
// 3. Message Handlers (for Manual Cache Management)
// --------------------------------------------------------------------------------
self.addEventListener('message', (event) => {
    if (!event.data) return;

    // Clear All Caches
    if (event.data.action === 'clearCache') {
        event.waitUntil(
            caches.keys().then((cacheNames) => {
                return Promise.all(
                    cacheNames.map((cacheName) => caches.delete(cacheName))
                );
            })
        );
    }

    // Manual Page Pre-caching
    if (event.data.action === 'preCachePages') {
        const baseUrl = event.data.baseUrl;
        const pagesToCache = [
            `${baseUrl}/dashboard`,
            `${baseUrl}/orders`,
            `${baseUrl}/orders/create`,
            `${baseUrl}/products`,
            `${baseUrl}/users`,
            `${baseUrl}/financial`,
            `${baseUrl}/financial/transactions`
        ];

        caches.open(CACHE_NAMES.pages).then((cache) => {
            pagesToCache.forEach((url) => {
                fetch(url).then((res) => {
                    if (res.ok) cache.put(url, res);
                });
            });
        });
    }
});

// Take control of clients immediately
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', () => self.clients.claim());
