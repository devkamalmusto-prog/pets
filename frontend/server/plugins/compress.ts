/** Everything written as text leaves packed, whether a page or an answer of the API. */
export default defineNitroPlugin((app) => {
  app.hooks.hook('beforeResponse', async (event, response) => {
    const { body } = response as { body?: unknown }
    // The server reads its own error page as text before sending it.
    if (event.path.startsWith('/__nuxt_error')) return
    if (getResponseHeader(event, 'content-encoding') || !(typeof body === 'string' || body instanceof Uint8Array)) return

    const way = packingFor(getRequestHeader(event, 'accept-encoding'))
    const bytes = typeof body === 'string' ? Buffer.from(body) : Buffer.from(body.buffer, body.byteOffset, body.byteLength)
    if (!isWorthPacking(String(getResponseHeader(event, 'content-type') ?? ''), bytes.length)) return

    appendResponseHeader(event, 'vary', 'Accept-Encoding')
    if (!way) return
    response.body = await pack(bytes, way)
    setResponseHeader(event, 'content-encoding', way)
    removeResponseHeader(event, 'content-length')
  })
})
