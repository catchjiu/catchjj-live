/* Catch JJ Member Update — service worker (Web Push + offline shell) */
const CACHE = 'catchjj-member-update-v29';
const SHELL = ['./index.html', './manifest.webmanifest', './icons/icon.svg'];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE).then(cache => cache.addAll(SHELL)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;
    if (!url.pathname.includes('/app/member-update/')) return;

    event.respondWith(
        fetch(event.request)
            .then(res => res)
            .catch(() => caches.match(event.request).then(r => r || caches.match('./index.html')))
    );
});

self.addEventListener('push', event => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (_) {
        data = { body: event.data ? event.data.text() : 'New payment submission' };
    }

    const title = data.title || 'Payment submission';
    const options = {
        body: data.body || 'A member payment is waiting for review.',
        icon: data.icon || './icons/icon.svg',
        badge: data.icon || './icons/icon.svg',
        tag: data.tag || 'catchjj-payment-pending',
        renotify: true,
        data: {
            url: data.url || './index.html?tab=submissions&filter=pending',
        },
    };

    event.waitUntil(
        self.registration.showNotification(title, options).then(() =>
            self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clients => {
                clients.forEach(client => client.postMessage({ type: 'PAYMENTS_UPDATED' }));
            })
        )
    );
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const targetUrl = event.notification.data?.url || './index.html?tab=submissions';
    const msgType = targetUrl.includes('tab=members') ? 'OPEN_MEMBERS' : 'OPEN_PAYMENTS';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clients => {
            for (const client of clients) {
                if ('focus' in client) {
                    client.postMessage({ type: msgType, url: targetUrl });
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});
