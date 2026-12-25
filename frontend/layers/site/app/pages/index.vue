<script setup lang="ts">
const { data: site } = useQuery(() => openApi.site)
const { public: { siteUrl } } = useRuntimeConfig()
const text = (key: string) => site.value?.texts[key] ?? ''

usePageSeo(() => ({
  title: text('seo_title'),
  description: text('seo_description'),
  data: {
    '@graph': [
      { '@type': 'WebSite', 'name': 'Pety', 'url': siteUrl, 'potentialAction': { '@type': 'SearchAction', 'target': `${siteUrl}/search?q={search_term_string}`, 'query-input': 'required name=search_term_string' } },
      { '@type': 'Organization', 'name': 'Pety', 'url': siteUrl, 'logo': `${siteUrl}/icon-512.png` },
      ...(site.value?.faqs.length ? [{ '@type': 'FAQPage', 'mainEntity': site.value.faqs.map(faq => ({ '@type': 'Question', 'name': faq.question, 'acceptedAnswer': { '@type': 'Answer', 'text': faq.answer } })) }] : []),
    ],
  },
}))
// The search engine title is a full sentence already.
useHead({ titleTemplate: title => title ?? 'Pety' })
</script>

<template>
  <div class="flex flex-col gap-8 md:gap-14">
    <HomeHero
      :title="text('hero_title')"
      :sub="text('hero_subtitle')"
      :totals="site?.totals"
    />
    <HomeDoors />
    <HomeCard />
    <HomeTags />
    <HomeSteps />
    <HomePlans />
    <HomeSyria />
    <HomeFaq :faqs="site?.faqs ?? []" />
  </div>
</template>
