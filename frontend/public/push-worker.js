/** Shows push messages while no page of the platform is open, and opens the page they are about. */
self.addEventListener('push', (event) => {
  const { notification = {}, data = {} } = event.data?.json() ?? {}
  if (!notification.title) return
  const tell = async () => {
    const pages = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
    pages.forEach(page => page.postMessage('push'))
    await self.registration.showNotification(notification.title, {
      body: notification.body, icon: '/icon-192.png', badge: '/icon-192.png', data: { link: data.link ?? '/' }, dir: 'auto',
    })
  }
  event.waitUntil(tell())
})

self.addEventListener('notificationclick', (event) => {
  event.notification.close()
  const address = new URL(event.notification.data.link, self.location.origin)
  if (address.origin !== self.location.origin) return
  const open = async () => {
    const [page] = await self.clients.matchAll({ type: 'window' })
    if (!page) return self.clients.openWindow(address.href)
    await page.focus()
    await page.navigate(address.href)
  }
  event.waitUntil(open())
})
