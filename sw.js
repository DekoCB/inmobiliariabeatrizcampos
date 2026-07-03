self.addEventListener('install', function(e) {
  self.skipWaiting();
});

self.addEventListener('activate', function(e) {
  e.waitUntil(clients.claim());
});

self.addEventListener('push', function(e) {
  var data = {};
  try {
    data = e.data ? e.data.json() : {};
  } catch(err) {
    data = { title: 'Nuevo mensaje', body: e.data ? e.data.text() : '' };
  }

  var title = data.title || 'Nuevo mensaje WhatsApp';
  var options = {
    body:     data.body    || 'Tienes mensajes nuevos en el CRM',
    icon:     '/icon-192.png',
    badge:    '/icon-72.png',
    tag:      'wa-crm-msg',
    renotify: true,
    vibrate:  [200, 100, 200, 100, 200],
    data:     { url: data.url || '/?vista=mensajes' },
    actions: [
      { action: 'open',    title: 'Ver mensajes' },
      { action: 'dismiss', title: 'Ignorar'      }
    ]
  };

  e.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function(e) {
  e.notification.close();
  if (e.action === 'dismiss') return;

  var targetUrl = (e.notification.data && e.notification.data.url)
    ? e.notification.data.url : '/';

  e.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true })
      .then(function(list) {
        for (var i = 0; i < list.length; i++) {
          if ('focus' in list[i]) return list[i].focus();
        }
        if (clients.openWindow) return clients.openWindow(targetUrl);
      })
  );
});