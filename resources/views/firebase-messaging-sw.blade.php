importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');

firebase.initializeApp(@json(config('notifications.firebase.web')));

const messaging = firebase.messaging();

// Messages are data-only, so we build the notification here (renders exactly once).
messaging.onBackgroundMessage((payload) => {
    const { title, body, url } = payload.data || {};
    self.registration.showNotification(title || 'New notification', { body, data: { url } });
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data && event.notification.data.url;
    if (url) event.waitUntil(clients.openWindow(url));
});
