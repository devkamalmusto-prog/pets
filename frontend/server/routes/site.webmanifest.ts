import { DESIGNED } from '#layers/core/shared/utils/setup'

/** The site as an app on a phone's home screen, with the name and colours the team chose. */
export default defineEventHandler((event) => {
  const { look, brand } = event.context.setup?.settings ?? {}
  const name = brand?.name ?? DESIGNED.brand.name
  const mark = brand?.mark

  setResponseHeader(event, 'content-type', 'application/manifest+json')
  return JSON.stringify({
    name,
    short_name: name,
    start_url: '/app',
    scope: '/',
    display: 'standalone',
    background_color: look?.page ?? '#f8f4ff',
    theme_color: look?.brand ?? '#3e0a69',
    icons: mark
      ? [{ src: mark.url, sizes: `${mark.width}x${mark.height}`, type: mark.mime }]
      : [{ src: '/icon-192.png', sizes: '192x192', type: 'image/png' }, { src: '/icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any maskable' }],
  })
})
