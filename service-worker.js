const CACHE_NAME = 'schoolos-pwa-v3';
const STATIC_ASSETS = [
    '/schoolos/offline.html',
    '/schoolos/assets/css/pwa-mobile.css',
    '/schoolos/assets/js/pwa-app.js'
    // Add other critical static assets here (Bootstrap, generic logos, etc.)
];

// Install Event - Cache Static Assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            console.log('[Service Worker] Caching Offline Page & Static Assets');
            return cache.addAll(STATIC_ASSETS);
        }).then(() => self.skipWaiting())
    );
});

// Activate Event - Clean Up Old Caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        console.log('[Service Worker] Clearing old cache:', cache);
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch Event - Network First Strategy for PHP Pages, Cache First for Static Assets
self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);

    // Skip cross-origin requests
    if (requestUrl.origin !== location.origin) {
        return;
    }

    // Bypass cache for tenant specific branding assets and uploads to prevent cross-tenant branding bleed
    if (requestUrl.pathname.match(/manifest\.php/i) || 
        requestUrl.pathname.match(/\/uploads\/school_/i) || 
        requestUrl.pathname.match(/favicon/i)) {
        return; // Fall through to Network-First for HTML/PHP below
    }

    // Cache-First for static assets (CSS, JS, Static Images, Fonts)
    if (requestUrl.pathname.match(/\.(css|js|png|jpg|jpeg|svg|gif|woff|woff2|ttf|eot|ico)$/i)) {
        event.respondWith(
            caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(event.request).then((networkResponse) => {
                    return caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, networkResponse.clone());
                        return networkResponse;
                    });
                });
            })
        );
        return;
    }

    // Network-First for HTML/PHP pages (with offline fallback)
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => {
                return caches.match('/schoolos/offline.html');
            })
        );
        return;
    }
});

// Background Sync - Architecture for Future Features
self.addEventListener('sync', (event) => {
    if (event.tag === 'sync-attendance') {
        console.log('[Service Worker] Syncing attendance in background');
        // Implement attendance sync logic
    }
});

// Push Notifications Architecture
self.addEventListener('push', (event) => {
    let data = { title: 'SchoolOS Notification', body: 'You have a new message.' };
    
    if (event.data) {
        data = event.data.json();
    }

    const options = {
        body: data.body,
        icon: '/schoolos/assets/icons/icon-192x192.png',
        badge: '/schoolos/assets/icons/icon-192x192.png',
        data: {
            url: data.url || '/schoolos/'
        }
    };

    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        clients.openWindow(event.notification.data.url)
    );
});
