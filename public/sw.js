self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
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

    event.waitUntil(clients.openWindow(targetUrl));
});
