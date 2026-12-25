import type { H3Event } from 'h3'

const SAFE = ['GET', 'HEAD']
const MAX_BODY = 16 * 1024 * 1024
const REQUEST_HEADERS = ['content-type', 'accept-language', 'precognition', 'precognition-validate-only']
const RESPONSE_HEADERS = ['content-type', 'content-language', 'precognition', 'precognition-success', 'retry-after']

/** The only door to the API. The access token stays in a cookie that page scripts cannot read. */
export default defineEventHandler(async (event) => {
  refuseOtherSites(event)

  const token = readToken(event)
  const path = event.path.replace(/^\/api\//, '')
  const response = await callApi(event, path, token)

  setResponseStatus(event, response.status)
  setResponseHeader(event, 'Cache-Control', 'no-store')
  for (const name of RESPONSE_HEADERS) {
    const value = response.headers.get(name)
    if (value) setResponseHeader(event, name, value)
  }

  // A change from the admin area shows on the next page, not some seconds later.
  if (response.ok && !SAFE.includes(event.method) && path.startsWith('admin/')) forgetSetup()
  if (token && (response.status === 401 || path.startsWith('auth/logout'))) dropToken(event)
  if (response.status === 204) return null
  if (!path.startsWith('auth/')) return new Uint8Array(await response.arrayBuffer())

  const body = await response.json()
  if (body.data?.token) {
    saveToken(event, body.data.token)
    delete body.data.token
  }
  return body
})

function refuseOtherSites(event: H3Event) {
  if (SAFE.includes(event.method)) return

  const origin = getRequestHeader(event, 'origin')
  const sameHost = !origin || new URL(origin).host === getRequestHost(event, { xForwardedHost: useRuntimeConfig(event).trustProxy })
  if (!sameHost || getRequestHeader(event, 'sec-fetch-site') === 'cross-site') {
    throw createError({ statusCode: 403, statusMessage: 'Forbidden' })
  }
  if (Number(getRequestHeader(event, 'content-length') ?? 0) > MAX_BODY) {
    throw createError({ statusCode: 413, statusMessage: 'Payload Too Large' })
  }
}

async function callApi(event: H3Event, path: string, token?: string): Promise<Response> {
  const headers = new Headers({ 'accept': 'application/json', 'x-forwarded-for': event.context.clientIp ?? '' })
  for (const name of REQUEST_HEADERS) {
    const value = getRequestHeader(event, name)
    if (value) headers.set(name, value)
  }
  if (token) headers.set('authorization', `Bearer ${token}`)

  const body = SAFE.includes(event.method) ? undefined : await readRawBody(event, false)
  try {
    return await fetch(`${useRuntimeConfig(event).apiUrl}/${path}`, { method: event.method, headers, body: body as BodyInit | undefined, redirect: 'manual' })
  }
  catch {
    return Response.json({ success: false, message: null, data: null, meta: { code: 'offline' }, errors: null }, { status: 503 })
  }
}
