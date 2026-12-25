/** Works out who is really calling once, so inner calls during server rendering keep the visitor's address. */
export default defineEventHandler((event) => {
  event.context.clientIp ??= getRequestIP(event, { xForwardedFor: useRuntimeConfig(event).trustProxy })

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
      'connect-src \'self\' https://firebaseinstallations.googleapis.com https://fcmregistrations.googleapis.com' + (import.meta.dev ? ' ws:' : ''),
      'worker-src \'self\'',
      'frame-ancestors \'none\'',
      'form-action \'self\'',
      'base-uri \'self\'',
      'object-src \'none\'',
    ].join('; '),
  })
})
