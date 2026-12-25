export interface PageSeo {
  title: string
  description?: string | null
  image?: string | null
  type?: 'website' | 'article' | 'profile'
  hidden?: boolean
  /** schema.org descriptions of what the page is about. */
  data?: Record<string, unknown> | Record<string, unknown>[] | null
  /** The list this page belongs to, shown by search engines above the title. */
  within?: { label: string, path: string }
}

/** Title, description, share picture and structured data of a page, from one short description. */
export function usePageSeo(page: () => PageSeo | null) {
  const { public: { siteUrl } } = useRuntimeConfig()
  const localePath = useLocalePath()
  const { brand, address } = useSetup()
  const image = () => page()?.image ?? address('share')
  const description = () => page()?.description?.slice(0, 160)

  useSeoMeta({
    title: () => page()?.title,
    ogTitle: () => page()?.title,
    description,
    ogDescription: description,
    ogImage: image,
    twitterImage: image,
    ogType: () => page()?.type ?? 'website',
    robots: () => page()?.hidden ? 'noindex' : 'index, follow, max-image-preview:large',
  })
  const trail = ({ title, within }: PageSeo) => within && {
    '@type': 'BreadcrumbList',
    'itemListElement': [{ name: brand.value, path: '/' }, { name: within.label, path: within.path }, { name: title }]
      .map(({ name, path }, at) => ({ '@type': 'ListItem', 'position': at + 1, name, ...(path && { item: siteUrl + localePath(path) }) })),
  }
  useHead({
    script: () => {
      const now = page()
      const graph = now && !now.hidden ? [now.data, trail(now)].flat().filter(Boolean) : []
      return graph.length
        ? [{ type: 'application/ld+json', key: 'page', innerHTML: JSON.stringify({ '@context': 'https://schema.org', '@graph': graph }).replace(/</g, '\\u003c') }]
        : []
    },
  })
}
