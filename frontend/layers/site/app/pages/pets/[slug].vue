<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { area } = useFormat()
const { data: card, loading, error, refresh } = useQuery(() => openApi.card(slug), { vital: true })
const { public: { siteUrl } } = useRuntimeConfig()

usePageSeo(() => card.value && {
  title: t('card.title', { name: card.value.name }),
  description: t(card.value.status === 'lost' ? 'card.lost_description' : 'card.description', { name: card.value.name, kind: card.value.breed ?? card.value.species.name, area: area(card.value.address) }),
  image: card.value.photo?.url,
  type: 'profile',
  hidden: !card.value.is_public,
  data: {
    '@type': 'ProfilePage',
    'url': `${siteUrl}/pets/${card.value.slug}`,
    'dateModified': card.value.updated_at,
    'mainEntity': { '@type': 'Thing', 'name': card.value.name, 'image': card.value.photo?.url, 'description': [card.value.breed ?? card.value.species.name, card.value.color].filter(Boolean).join('، '), 'identifier': card.value.code },
  },
})
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <CardView
      v-if="card"
      :card="card"
    />
  </UiAsync>
</template>
