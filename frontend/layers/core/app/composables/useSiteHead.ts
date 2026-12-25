/** What every page carries: its language and direction, its twin in the other language, and the name after the title. */
export function useSiteHead() {
  const head = useLocaleHead({ seo: true })
  const { brand, address, of } = useSetup()
  const settings = { look: of('look'), brand: of('brand') }

  const icon = computed(() => {
    const mark = settings.brand.value.mark?.url
    return [{ rel: 'icon' as const, type: mark ? 'image/webp' : 'image/png', href: mark ?? '/favicon.png' }, { rel: 'apple-touch-icon' as const, href: mark ?? '/apple-touch-icon.png' }]
  })

  useHead(() => ({
    htmlAttrs: head.value.htmlAttrs,
    link: [...head.value.link, ...icon.value],
    meta: [...head.value.meta, { name: 'theme-color', content: String(settings.look.value.brand ?? '#3e0a69') }],
    titleTemplate: (title?: string) => title ? `${title} | ${brand.value}` : brand.value,
  }))
  useSeoMeta({ ogSiteName: brand, ogImage: () => address('share'), twitterCard: 'summary_large_image' })
}
