import tailwindcss from '@tailwindcss/vite'

const locales = ['', '/en']

/** The same rule for every language of a page. */
const forPages = <T>(paths: string[], rule: T) =>
  Object.fromEntries(paths.flatMap(path => locales.map(prefix => [prefix + path, rule] as const)))

export default defineNuxtConfig({
  modules: ['@nuxtjs/i18n', '@nuxt/eslint'],

  app: {
    head: {
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
        { name: 'theme-color', content: '#3e0a69' },
      ],
      link: [
        { rel: 'icon', type: 'image/png', href: '/favicon.png' },
        { rel: 'apple-touch-icon', href: '/apple-touch-icon.png' },
        { rel: 'manifest', href: '/site.webmanifest' },
      ],
    },
  },

  css: ['#layers/core/app/assets/main.css'],

  runtimeConfig: {
    // NUXT_API_URL: where the Laravel API answers. Only this server talks to it.
    apiUrl: 'http://127.0.0.1:8000/api/v1',
    // NUXT_TRUST_PROXY=true when a load balancer in front sets X-Forwarded-For.
    trustProxy: false,
    public: {
      siteUrl: 'http://localhost:3000',
      mapTiles: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    },
  },

  routeRules: {
    // Public pages: rendered on the server, answered from cache, refreshed in the background.
    ...forPages(['/', '/pages/**', '/adopt', '/lost', '/community', '/community/groups', '/pricing', '/occasions'], { swr: 60 }),
    ...forPages(['/pets/**', '/vets/**', '/directory/**', '/people/**', '/lost/**', '/community/**', '/occasions/**'], { swr: 30 }),
    // Signed-in areas are an app: one small shell, then data only.
    ...forPages(['/app/**', '/vet/**', '/org/**', '/admin/**', '/verify'], { ssr: false, robots: false, headers: { 'X-Robots-Tag': 'noindex' } }),
    ...forPages(['/q/**', '/care/**'], { headers: { 'X-Robots-Tag': 'noindex', 'Cache-Control': 'no-store' } }),
    '/brand/**': { headers: { 'Cache-Control': 'public, max-age=31536000, immutable' } },
  },

  experimental: {
    typedPages: false,
    viewTransition: false,
    payloadExtraction: false,
  },

  compatibilityDate: '2026-12-01',

  nitro: {
    compressPublicAssets: { gzip: true, brotli: true },
    storage: { cache: { driver: 'lru-cache', max: 2000 } },
  },

  vite: {
    plugins: [tailwindcss()],
    // Small fonts stay files, so the security policy needs no exception for them.
    build: { assetsInlineLimit: 0 },
  },

  typescript: { strict: true },

  eslint: { config: { stylistic: true } },

  // Each layer brings its own words; the languages themselves are named here.
  i18n: {
    strategy: 'prefix_except_default',
    defaultLocale: 'ar',
    // Search engines and shared links always get the language in the address; people switch it by hand.
    detectBrowserLanguage: false,
    baseUrl: process.env.NUXT_PUBLIC_SITE_URL ?? 'http://localhost:3000',
    locales: [
      { code: 'ar', language: 'ar-SY', dir: 'rtl', name: 'العربية' },
      { code: 'en', language: 'en', dir: 'ltr', name: 'English' },
    ],
  },
})
