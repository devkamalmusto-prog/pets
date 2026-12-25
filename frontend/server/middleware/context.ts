import type { H3Event } from 'h3'

declare module 'h3' {
  interface H3EventContext {
    clientIp?: string
    /** This server asks itself for a page to keep. */
    drawing?: boolean
  }
}

const NO_PAGE = /^\/(?:api|_nuxt|brand)\//

/** An error page is drawn at its own address and names the one that failed. */
const addressOf = (event: H3Event) => event.path.startsWith('/__nuxt_error') ? String(getQuery(event).url ?? '/') : event.path

/** Where the live line goes. Browsers do not all count it as this site, even on the same host. */
function liveSource(event: H3Event) {
  const live = event.context.setup?.live
  if (!live) return ''
  const host = live.host ?? getRequestHost(event).replace(/:\d+$/, '')
  return ['ws', 'wss'].map(scheme => ` ${scheme}://${host}${live.port ? `:${live.port}` : ''}`).join('')
}

/** Works out who is calling and what the team chose, once for everything that follows. */
export default defineEventHandler(async (event) => {
  event.context.drawing = getRequestHeader(event, 'x-drawing') === DRAWING
  event.context.clientIp ??= event.context.drawing
    ? getRequestHeader(event, 'x-drawing-for')
    : getRequestIP(event, { xForwardedFor: useRuntimeConfig(event).trustProxy })
  if (!NO_PAGE.test(event.path)) event.context.setup ??= await readSetup(/^\/en(?=[/?]|$)/.test(addressOf(event)) ? 'en' : 'ar')

  if (getRequestProtocol(event, { xForwardedProto: true }) === 'https') setResponseHeader(event, 'Strict-Transport-Security', 'max-age=31536000')
  setResponseHeaders(event, {
    'X-Content-Type-Options': 'nosniff',
    'X-Frame-Options': 'DENY',
    'Referrer-Policy': 'strict-origin-when-cross-origin',
    'Permissions-Policy': 'camera=(self), geolocation=(self), microphone=()',
    'Content-Security-Policy': [
      'default-src \'self\'',
      'script-src \'self\' \'unsafe-inline\'',
      'style-src \'self\' \'unsafe-inline\'',
      'img-src \'self\' data: blob: http: https:',
      'connect-src \'self\' https://firebaseinstallations.googleapis.com https://fcmregistrations.googleapis.com' + liveSource(event) + (import.meta.dev ? ' ws:' : ''),
      'worker-src \'self\'',
      'frame-ancestors \'none\'',
      'form-action \'self\'',
      'base-uri \'self\'',
      'object-src \'none\'',
    ].join('; '),
  })
})
