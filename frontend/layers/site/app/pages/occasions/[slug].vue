<script setup lang="ts">
const { brand } = useSetup()
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { area, day } = useFormat()
const { data: occasion, loading, error, refresh } = useQuery(() => openApi.occasion(slug), { vital: true })
const { public: { siteUrl } } = useRuntimeConfig()

usePageSeo(() => occasion.value && {
  title: occasion.value.title,
  description: occasion.value.about ?? t('occasion.line', { kind: t(`occasion.kind.${occasion.value.kind}`), name: occasion.value.host.name, date: day(occasion.value.starts_at), area: area(occasion.value.address) }),
  image: (occasion.value.photo ?? occasion.value.host.photo)?.url,
  type: 'article',
  within: { label: t('occasion.page_title'), path: '/occasions' },
  data: {
    '@type': 'Event',
    'name': occasion.value.title,
    'startDate': occasion.value.starts_at,
    'eventStatus': `https://schema.org/${occasion.value.cancelled ? 'EventCancelled' : 'EventScheduled'}`,
    'eventAttendanceMode': 'https://schema.org/OfflineEventAttendanceMode',
    'url': `${siteUrl}/occasions/${occasion.value.slug}`,
    'image': (occasion.value.photo ?? occasion.value.host.photo)?.url,
    'description': occasion.value.about,
    'location': { '@type': 'Place', 'name': area(occasion.value.address), 'address': { '@type': 'PostalAddress', 'addressCountry': 'SY', 'addressRegion': occasion.value.address.governorate?.name, 'addressLocality': occasion.value.address.city?.name } },
    'organizer': { '@type': 'Organization', 'name': brand.value, 'url': siteUrl },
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
    <OccasionView
      v-if="occasion"
      :occasion="occasion"
    >
      <UiButton
        v-if="occasion.is_open"
        tone="mint"
        size="lg"
        icon="paw-print"
        :to="`/app/occasions/${occasion.id}/join`"
      >
        {{ $t('occasion.join') }}
      </UiButton>
      <SocialShareButton :title="occasion.title" />
    </OccasionView>
  </UiAsync>
</template>
