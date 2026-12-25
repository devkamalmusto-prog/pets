const PRIVATE_AREAS = ['/api/', ...['/app', '/chat', '/desk', '/vet$', '/vet/', '/org/', '/admin', '/care/', '/q/', '/rx/'].flatMap(path => [path, `/en${path}`])]

export default defineEventHandler((event) => {
  setResponseHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  const { siteUrl } = useRuntimeConfig(event).public
  return ['User-agent: *', ...PRIVATE_AREAS.map(path => `Disallow: ${path}`), '', `Sitemap: ${siteUrl}/sitemap.xml`, ''].join('\n')
})
