/** Answers public pages from memory for as long as the admin area says, or draws each one anew when it says so. */
export default defineEventHandler(async (event) => {
  const { setup, clientIp, drawing } = event.context
  if (drawing || !setup || event.method !== 'GET' || !isKept(event.path)) return

  const { page, plain } = await Promise.resolve(finishedPage(event.path, clientIp ?? '', setup.caches.pages, setup.version)).then(async page => ({
    page,
    plain: page.headers['content-encoding'] === 'br' && packingFor(getRequestHeader(event, 'accept-encoding')) !== 'br',
  }))
  setResponseStatus(event, page.status)
  setResponseHeaders(event, { ...page.headers, 'cache-control': 'public, max-age=0, must-revalidate', 'etag': page.tag })
  if (page.status === 200 && getRequestHeader(event, 'if-none-match') === page.tag) {
    setResponseStatus(event, 304)
    return null
  }
  if (!plain) return page.body

  // Old browsers get it unpacked, and packed again in the way they know.
  removeResponseHeader(event, 'content-encoding')
  return await unpack(page.body)
})
