<script setup lang="ts">
const head = useLocaleHead({ seo: true })
const { public: { siteUrl } } = useRuntimeConfig()

useHead(() => ({
  htmlAttrs: head.value.htmlAttrs,
  link: head.value.link,
  meta: head.value.meta,
  titleTemplate: (title?: string) => title ? `${title} | Pety` : 'Pety',
}))
useSeoMeta({ ogSiteName: 'Pety', ogImage: `${siteUrl}/icon-512.png`, twitterCard: 'summary_large_image' })
</script>

<template>
  <NuxtLoadingIndicator
    color="var(--color-mint)"
    :height="4"
    :throttle="80"
  />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
  <UiConfirmHost />
  <UiToastHost />
</template>
