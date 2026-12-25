<script setup lang="ts">
import { HomeApp, HomeCard, HomeDoors, HomePlans, HomeSteps, HomeSyria, HomeTags } from '#components'

/** The team chooses the sections and their order. */
const SECTIONS: Record<string, Component> = { doors: HomeDoors, card: HomeCard, app: HomeApp, tags: HomeTags, steps: HomeSteps, plans: HomePlans, syria: HomeSyria }
const { data: site } = useQuery(() => openApi.site)
const { public: { siteUrl } } = useRuntimeConfig()
const { brand, address, of } = useSetup()
const chosen = of('home')
const text = (key: string) => site.value?.texts[key] ?? ''

usePageSeo(() => ({
  title: text('seo_title'),
  description: text('seo_description'),
  data: [
    { '@type': 'WebSite', 'name': brand.value, 'url': siteUrl, 'potentialAction': { '@type': 'SearchAction', 'target': `${siteUrl}/search?q={search_term_string}`, 'query-input': 'required name=search_term_string' } },
    { '@type': 'Organization', 'name': brand.value, 'url': siteUrl, 'logo': address('mark') },
    ...(site.value?.faqs.length ? [{ '@type': 'FAQPage', 'mainEntity': site.value.faqs.map(faq => ({ '@type': 'Question', 'name': faq.question, 'acceptedAnswer': { '@type': 'Answer', 'text': faq.answer } })) }] : []),
  ],
}))
// The search engine title is a full sentence already.
useHead({ titleTemplate: title => title ?? brand.value })
</script>

<template>
  <div class="flex flex-col gap-8 md:gap-14">
    <template
      v-for="section in chosen.sections"
      :key="section"
    >
      <HomeHero
        v-if="section === 'hero'"
        :title="text('hero_title')"
        :sub="text('hero_subtitle')"
        :totals="site?.totals"
      />
      <HomeBlocks
        v-else-if="section === 'blocks'"
        :blocks="site?.blocks ?? []"
      />
      <HomeFaq
        v-else-if="section === 'faq'"
        :faqs="site?.faqs ?? []"
      />
      <component
        :is="SECTIONS[section]"
        v-else-if="SECTIONS[section]"
      />
    </template>
  </div>
</template>
