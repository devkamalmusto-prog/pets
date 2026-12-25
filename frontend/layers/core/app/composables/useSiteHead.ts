/** What every page carries: its language and direction, its twin in the other language, and the name after the title. */
export function useSiteHead() {
  const head = useLocaleHead({ seo: true })
  const { public: { siteUrl } } = useRuntimeConfig()

  useHead(() => ({
    htmlAttrs: head.value.htmlAttrs,
    link: head.value.link,
    meta: head.value.meta,
    titleTemplate: (title?: string) => title ? `${title} | Pety` : 'Pety',
  }))
  useSeoMeta({ ogSiteName: 'Pety', ogImage: `${siteUrl}/icon-512.png`, twitterCard: 'summary_large_image' })
}
