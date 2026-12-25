/** Index of the sitemap files. The API says how many are needed. */
export default defineCachedEventHandler(async (event) => {
  const { siteUrl } = useRuntimeConfig(event).public
  const { meta } = await publicApi('sitemap')
  const files = Array.from({ length: Number(meta.chunks) }, (_, index) => `<sitemap><loc>${siteUrl}/sitemap/${index + 1}.xml</loc></sitemap>`)
  return xml(`<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${files.join('')}</sitemapindex>`)
}, { maxAge: 3600 })
