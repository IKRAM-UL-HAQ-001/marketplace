importScripts('https://www.gstatic.com/firebasejs/13.3.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/13.3.0/firebase-messaging-compat.js');
importScripts('/firebase-messaging-config.js');

firebase.initializeApp(self.firebaseConfig);
const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
  const data = payload.data || {};
  const title = payload.notification?.title || 'ReMarket';
  self.registration.showNotification(title, {
    body: payload.notification?.body || '',
    icon: '/icons/icon-192.png',
    data: { target: notificationPath(data) },
  });
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  event.stopImmediatePropagation();
  const target = new URL(event.notification.data?.target || '/notifications', self.location.origin).href;
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
    for (const client of clients) {
      if (new URL(client.url).origin === self.location.origin) return client.navigate(target).then(() => client.focus());
    }
    return self.clients.openWindow(target);
  }));
});

function notificationPath(data) {
  const conversationId = data.conversationId || data.conversation_id;
  if (data.type === 'message' && conversationId) return `/chat/${encodeURIComponent(conversationId)}`;
  const productId = data.productId || data.product_id || data.listingId;
  if (productId) return `/product/${encodeURIComponent(productId)}`;
  return '/notifications';
}
