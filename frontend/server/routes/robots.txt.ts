const PRIVATE_AREAS = ['/api/', '/app', '/vet$', '/vet/', '/org/', '/admin', '/care/', '/q/', '/en/app', '/en/vet$', '/en/vet/', '/en/org/', '/en/admin', '/en/care/', '/en/q/']

export default defineEventHandler((event) => {
  setResponseHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  const { siteUrl } = useRuntimeConfig(event).public
  return ['User-agent: *', ...PRIVATE_AREAS.map(path => `Disallow: ${path}`), '', `Sitemap: ${siteUrl}/sitemap.xml`, ''].join('\n')
})
