/**
 * Club Manager – Service Worker v2.0
 *
 * Strategien:
 *   - App-Shell (HTML, CSS, JS):  Cache-first, Background-Update
 *   - API/AJAX-Calls:             Network-first, Cache-Fallback
 *   - Bilder:                     Cache-first, lange TTL
 *   - Offline-Fallback:           Zeigt eigene Offline-Seite
 */

const CACHE_VERSION   = 'tb-v2.0';
const SHELL_CACHE     = `${CACHE_VERSION}-shell`;
const DATA_CACHE      = `${CACHE_VERSION}-data`;
const IMAGE_CACHE     = `${CACHE_VERSION}-img`;

// Ressourcen die beim Install gecacht werden (App-Shell)
const SHELL_URLS = [
    '/?tb_app=1',
    '/?tb_app=1&view=my',
    '/wp-content/plugins/club-manager/public/css/frontend.css',
    '/wp-content/plugins/club-manager/public/js/frontend.js',
    '/wp-content/plugins/club-manager/pwa/offline.html',
];

// ── Install ────────────────────────────────────────────────────
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(SHELL_CACHE)
            .then(cache => cache.addAll(SHELL_URLS.filter(url => !url.includes('undefined'))))
            .then(() => self.skipWaiting())
            .catch(err => console.warn('SW install cache error:', err))
    );
});

// ── Activate: alte Caches löschen ─────────────────────────────
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(k => k.startsWith('tb-') && k !== SHELL_CACHE && k !== DATA_CACHE && k !== IMAGE_CACHE)
                    .map(k => caches.delete(k))
            )
        ).then(() => self.clients.claim())
    );
});

// ── Fetch ──────────────────────────────────────────────────────
self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);

    // Nur eigene Domain
    if ( url.origin !== location.origin ) return;

    // AJAX/API → Network-first
    if ( url.pathname.includes('admin-ajax.php') || url.searchParams.has('tb_ical') ) {
        event.respondWith( networkFirst(request, DATA_CACHE, 30) );
        return;
    }

    // Bilder → Cache-first (lange TTL)
    if ( /\.(png|jpg|jpeg|gif|webp|svg|ico)$/i.test(url.pathname) ) {
        event.respondWith( cacheFirst(request, IMAGE_CACHE) );
        return;
    }

    // CSS / JS → Stale-while-revalidate
    if ( /\.(css|js)$/i.test(url.pathname) ) {
        event.respondWith( staleWhileRevalidate(request, SHELL_CACHE) );
        return;
    }

    // PWA-Shell-Seiten → Network-first mit Offline-Fallback
    if ( url.searchParams.has('tb_app') ) {
        event.respondWith( networkFirst(request, SHELL_CACHE, 5, true) );
        return;
    }
});

// ── Push Notifications ─────────────────────────────────────────
self.addEventListener('push', event => {
    if ( ! event.data ) return;
    let data = {};
    try { data = event.data.json(); } catch(e) { data = { title: 'Club Manager', body: event.data.text() }; }

    event.waitUntil(
        self.registration.showNotification(data.title || 'Club Manager', {
            body:    data.body    || '',
            icon:    data.icon    || '/wp-content/plugins/club-manager/pwa/icons/icon-192.png',
            badge:   data.badge   || '/wp-content/plugins/club-manager/pwa/icons/icon-72.png',
            tag:     data.tag     || 'tb-notification',
            data:    data.url     || '/?tb_app=1',
            actions: data.actions || [],
            vibrate: [200, 100, 200],
        })
    );
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const url = event.notification.data || '/?tb_app=1';
    event.waitUntil(
        clients.matchAll({ type: 'window' }).then(windowClients => {
            for (const client of windowClients) {
                if ( client.url === url && 'focus' in client ) return client.focus();
            }
            if ( clients.openWindow ) return clients.openWindow(url);
        })
    );
});

// ── Background Sync (Buchungen offline vormerken) ──────────────
self.addEventListener('sync', event => {
    if ( event.tag === 'tb-sync-bookings' ) {
        event.waitUntil( syncPendingBookings() );
    }
});

async function syncPendingBookings() {
    const pending = await getPendingFromIDB();
    for ( const booking of pending ) {
        try {
            const response = await fetch('/wp-admin/admin-ajax.php', {
                method: 'POST',
                body:   new URLSearchParams(booking),
            });
            if ( response.ok ) await removePendingFromIDB(booking.id);
        } catch(e) {
            console.warn('Sync failed for booking', booking.id);
        }
    }
}

// ── Cache-Strategien ───────────────────────────────────────────

async function cacheFirst(request, cacheName) {
    const cached = await caches.match(request);
    if ( cached ) return cached;
    try {
        const response = await fetch(request);
        if ( response.ok ) {
            const cache = await caches.open(cacheName);
            cache.put(request, response.clone());
        }
        return response;
    } catch(e) {
        return offlineFallback(request);
    }
}

async function networkFirst(request, cacheName, timeoutSecs = 5, useOfflineFallback = false) {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), timeoutSecs * 1000);
    try {
        const response = await fetch(request, { signal: controller.signal });
        clearTimeout(timeout);
        if ( response.ok ) {
            const cache = await caches.open(cacheName);
            cache.put(request, response.clone());
        }
        return response;
    } catch(e) {
        clearTimeout(timeout);
        const cached = await caches.match(request);
        if ( cached ) return cached;
        if ( useOfflineFallback ) return offlineFallback(request);
        throw e;
    }
}

async function staleWhileRevalidate(request, cacheName) {
    const cache  = await caches.open(cacheName);
    const cached = await cache.match(request);
    const fetchPromise = fetch(request).then(response => {
        if ( response.ok ) cache.put(request, response.clone());
        return response;
    }).catch(() => {});
    return cached || fetchPromise;
}

async function offlineFallback(request) {
    if ( request.headers.get('Accept')?.includes('text/html') ) {
        const cached = await caches.match('/wp-content/plugins/club-manager/pwa/offline.html');
        if ( cached ) return cached;
    }
    return new Response('Offline – keine Verbindung', { status: 503, statusText: 'Service Unavailable' });
}

// ── IndexedDB Helpers für Background Sync ─────────────────────
function openIDB() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open('tb-offline', 1);
        req.onupgradeneeded = e => e.target.result.createObjectStore('pending', { keyPath: 'id', autoIncrement: true });
        req.onsuccess = e => resolve(e.target.result);
        req.onerror   = e => reject(e.target.error);
    });
}

async function getPendingFromIDB() {
    const db    = await openIDB();
    return new Promise((resolve, reject) => {
        const tx  = db.transaction('pending', 'readonly');
        const req = tx.objectStore('pending').getAll();
        req.onsuccess = () => resolve(req.result);
        req.onerror   = () => reject(req.error);
    });
}

async function removePendingFromIDB(id) {
    const db = await openIDB();
    return new Promise((resolve, reject) => {
        const tx  = db.transaction('pending', 'readwrite');
        const req = tx.objectStore('pending').delete(id);
        req.onsuccess = () => resolve();
        req.onerror   = () => reject(req.error);
    });
}
