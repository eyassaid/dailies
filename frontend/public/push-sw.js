// Push notifications (goal reminders). Imported into the Workbox service worker that
// vite-plugin-pwa generates (vite.config.js → workbox.importScripts), so it runs in
// production builds only. Payload: { title, body, url, tag, notification_id } from
// App\Notifications\Goal\GoalReminderNotification::toWebPush().

self.addEventListener('push', (event) => {
  let data
  try {
    data = event.data ? event.data.json() : {}
  } catch {
    data = { body: event.data?.text() } // not JSON: show the plain text
  }

  event.waitUntil(
    Promise.all([
      self.registration.showNotification(data.title || 'My Daily', {
        body: data.body || '',
        tag: data.tag, // a newer reminder replaces the previous one instead of stacking
        renotify: Boolean(data.tag),
        icon: '/pwa-192x192.png',
        badge: '/pwa-64x64.png',
        data: { url: data.url || '/' },
      }),
      // Let open tabs refresh their unread badge
      self.clients
        .matchAll({ type: 'window', includeUncontrolled: true })
        .then((clients) => clients.forEach((client) => client.postMessage({ type: 'notification-received' }))),
    ]),
  )
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  const url = new URL(event.notification.data?.url || '/', self.location.origin).href

  // Reuse an open window of the app when there is one, otherwise open a new one
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      const client = clients.find((c) => new URL(c.url).origin === self.location.origin)
      if (!client) return self.clients.openWindow(url)
      return client
        .focus()
        .then((focused) => focused.navigate(url))
        .catch(() => self.clients.openWindow(url))
    }),
  )
})
