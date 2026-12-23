/*
 * Student platform service worker.
 * Pages and Livewire requests always go to the network (they carry private data and live exams);
 * only static assets are cached, and an offline page is shown when there is no connection.
 */
const VERSION = 'v3';
const STAFF_PATHS = ['/admin', '/advisor', '/instructor'];
const isStaffPath = (pathname) => STAFF_PATHS.some((path) => pathname === path || pathname.startsWith(path + '/'));
const STATIC_CACHE = `student-static-${VERSION}`;
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/images/pwa/icon-192.png', '/images/logo-icon.png'];
const STATIC_PATHS = ['/assets/', '/build/', '/images/', '/css/'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('student-static-') && key !== STATIC_CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET') {
        return;
    }

    if (isStaffPath(url.pathname)) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    const isStatic = url.origin === self.location.origin && STATIC_PATHS.some((path) => url.pathname.startsWith(path));
    const isFont = url.hostname === 'fonts.googleapis.com' || url.hostname === 'fonts.gstatic.com';

    if (!isStatic && !isFont) {
        return;
    }

    event.respondWith(
        caches.open(STATIC_CACHE).then((cache) => cache.match(request).then((cached) => {
            const network = fetch(request).then((response) => {
                if (response.ok || response.type === 'opaque') {
                    cache.put(request, response.clone());
                }
                return response;
            }).catch(() => cached);

            return cached || network;
        }))
    );
});

self.addEventListener('push', (event) => {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = {title: 'منصة الطالب', body: event.data ? event.data.text() : ''};
    }

    const title = payload.title || 'منصة الطالب';
    const options = {
        body: payload.body || '',
        icon: payload.icon || '/images/pwa/icon-192.png',
        badge: payload.badge || '/images/pwa/badge-96.png',
        lang: payload.lang || 'ar',
        dir: payload.dir || 'rtl',
        tag: payload.tag,
        renotify: Boolean(payload.tag),
        data: payload.data || {},
    };

    event.waitUntil(Promise.all([
        self.registration.showNotification(title, options),
        self.navigator && 'setAppBadge' in self.navigator ? self.navigator.setAppBadge().catch(() => {}) : Promise.resolve(),
    ]));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL((event.notification.data && event.notification.data.url) || '/notifications', self.location.origin);

    if (target.origin !== self.location.origin) {
        return;
    }

    event.waitUntil(self.clients.matchAll({type: 'window', includeUncontrolled: true}).then((windows) => {
        const existing = windows.find((client) => !isStaffPath(new URL(client.url).pathname));
        if (existing) {
            return existing.navigate(target.href).then((client) => (client || existing).focus());
        }
        return self.clients.openWindow(target.href);
    }));
});
