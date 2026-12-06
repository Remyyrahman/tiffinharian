const CACHE_NAME = 'tiffin-admin-v1';
const OFFLINE_URLS = [
    '/images/pwa-192.png',
    '/images/pwa-512.png',
    '/images/tiffin-harian-logo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(OFFLINE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((names) => Promise.all(names.filter((name) => name !== CACHE_NAME).map((name) => caches.delete(name))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = { title: 'Tiffin Harian', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.registration.showNotification(payload.title || 'Order baharu Tiffin Harian', {
            body: payload.body || 'Ada order baharu dalam sistem.',
            icon: '/images/pwa-192.png',
            badge: '/images/pwa-192.png',
            tag: payload.tag || 'tiffin-order',
            renotify: true,
            data: { url: payload.url || '/admin/orders' },
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = new URL(event.notification.data?.url || '/admin/orders', self.location.origin).href;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url.includes('/admin') && 'focus' in client) {
                    return client.navigate(targetUrl).then(() => client.focus());
                }
            }

            return clients.openWindow(targetUrl);
        })
    );
});
