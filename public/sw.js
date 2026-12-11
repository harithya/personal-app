// Service worker for PWA installability and browser notifications.
// Message delivery itself still uses polling in the page; real background
// push is not enabled yet, but the push handler is ready for it.

self.addEventListener('install', () => {
    void self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', () => {
    // Let the browser handle every request. This listener only keeps the app
    // installable; there is no offline cache yet.
});

self.addEventListener('push', (event) => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch {
        payload = {};
    }

    const title = payload.title || 'Pesan baru';
    const options = {
        body: payload.body || 'Ada pesan baru.',
        tag: payload.tag || 'whatsapp-unread',
        renotify: true,
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        data: { url: payload.url || '/app/whatsapp' },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = event.notification.data?.url || '/app/whatsapp';
    const targetUrl = new URL(url, self.location.origin);

    event.waitUntil(
        self.clients
            .matchAll({ type: 'window', includeUncontrolled: true })
            .then((clients) => {
                for (const client of clients) {
                    const clientUrl = new URL(client.url);

                    if (
                        clientUrl.origin === targetUrl.origin &&
                        (clientUrl.pathname === targetUrl.pathname ||
                            clientUrl.pathname.startsWith(`${targetUrl.pathname}/`)) &&
                        'focus' in client
                    ) {
                        return client.focus();
                    }
                }

                return self.clients.openWindow(targetUrl.href);
            }),
    );
});
