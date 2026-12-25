export interface PageSeo {
  title: string
  description?: string | null
  image?: string | null
  type?: 'website' | 'article' | 'profile'
  hidden?: boolean
  /** schema.org description of the page. */
  data?: Record<string, unknown> | null
}

/** Title, description, share picture and structured data of a page, from one short description. */
export function usePageSeo(page: () => PageSeo | null) {
  const { public: { siteUrl } } = useRuntimeConfig()
  const image = () => page()?.image ?? `${siteUrl}/icon-512.png`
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
  useHead({
    script: () => {
      const data = page()?.data
      return data
        ? [{ type: 'application/ld+json', key: 'page', innerHTML: JSON.stringify({ '@context': 'https://schema.org', ...data }).replace(/</g, '\\u003c') }]
        : []
    },
  })
}
