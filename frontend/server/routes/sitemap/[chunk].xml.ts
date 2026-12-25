const STATIC_PAGES = ['/', '/directory', '/vets', '/adopt', '/lost', '/hosts', '/community', '/community/groups', '/occasions', '/pricing']

export default defineEventHandler(async (event) => {
  const { siteUrl } = useRuntimeConfig(event).public
  const chunk = Number.parseInt(getRouterParam(event, 'chunk.xml') ?? getRouterParam(event, 'chunk') ?? '1') || 1
  const { data } = await publicApi<{ loc: string, lastmod: string }[]>(`sitemap/${chunk}`)

  const entry = (path: string, lastmod?: string) => {
    const address = (prefix: string) => xmlEscape(siteUrl + encodeURI(prefix + path))
    return `<url><loc>${address('')}</loc>${lastmod ? `<lastmod>${lastmod}</lastmod>` : ''}`
      + `<xhtml:link rel="alternate" hreflang="ar" href="${address('')}"/><xhtml:link rel="alternate" hreflang="en" href="${address('/en')}"/></url>`
  }
  const urls = [...(chunk === 1 ? STATIC_PAGES.map(path => entry(path)) : []), ...data.map(row => entry(row.loc, row.lastmod))]
  return xml(`<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">${urls.join('')}</urlset>`)
})
