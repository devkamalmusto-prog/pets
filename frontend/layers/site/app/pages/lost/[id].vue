<script setup lang="ts">
const id = String(useRoute().params.id)
const { t } = useI18n()
const { area, time } = useFormat()
const { data: alert, loading, error, refresh } = useQuery(() => openApi.alert(id), { vital: true })
const telling = ref(false)
const pins = computed(() => alert.value?.address.location ? [{ id, label: t('lost.last_seen'), tone: 'red' as const, ...alert.value.address.location }] : [])
const facts = computed(() => alert.value
  ? [
      { label: t('lost.last_seen'), value: time(alert.value.last_seen_at), icon: 'clock' },
      { label: t('lost.where'), value: area(alert.value.address), icon: 'map-pin' },
      { label: t('lost.reward'), value: alert.value.reward, icon: 'gift' },
      { label: t('lost.notes'), value: alert.value.notes, icon: 'notebook-pen' },
      { label: t('lost.approach'), value: alert.value.card.emergency_instructions, icon: 'hand-heart' },
      { label: t('pet.allergies'), value: alert.value.card.allergies, icon: 'wheat-off' },
    ]
  : [])

usePageSeo(() => alert.value && {
  title: t('lost.page_title', { name: alert.value.pet.name, area: area(alert.value.address) }),
  description: t('card.lost_description', { name: alert.value.pet.name, kind: alert.value.pet.breed ?? alert.value.pet.species.name, area: area(alert.value.address) }),
  image: alert.value.pet.photo?.url,
  type: 'article',
})
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="alert">
      <PetPassport
        :pet="alert.card"
        :code="alert.card.url"
        heading="h1"
        eager
      >
        <div class="grid grid-cols-2 gap-2.5">
          <UiButton
            v-if="alert.card.phone"
            :to="`tel:${alert.card.phone}`"
            tone="light"
            size="lg"
            icon="phone"
            class="text-red"
          >
            {{ $t('lost.call') }}
          </UiButton>
          <UiButton
            tone="mint"
            size="lg"
            icon="eye"
            :class="{ 'col-span-2': !alert.card.phone }"
            @click="telling = true"
          >
            {{ $t('lost.i_saw') }}
          </UiButton>
        </div>
      </PetPassport>
      <div class="grid gap-4 md:grid-cols-2">
        <UiPanel
          :title="$t('lost.details')"
          icon="siren"
        >
          <template #actions>
            <SocialShareButton :title="$t('lost.page_title', { name: alert.pet.name, area: area(alert.address) })" />
          </template>
          <UiFacts :facts="facts" />
        </UiPanel>
        <UiMap
          v-if="pins.length"
          :pins="pins"
          class="min-h-80"
        />
      </div>
      <LostSightingDialog
        v-if="telling"
        v-model="telling"
        :alert="alert"
      />
    </template>
  </UiAsync>
</template>
