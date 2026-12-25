<script setup lang="ts">
definePageMeta({ layout: 'bare' })
const token = String(useRoute().params.token)
const { t } = useI18n()
const { date } = useFormat()
const { data: card, loading, error, refresh } = useQuery(() => openApi.care(token), { vital: true })
const facts = computed(() => card.value
  ? [
      { label: t('pet.food'), value: card.value.dietary_notes, icon: 'bone' },
      { label: t('pet.allergies'), value: card.value.allergies, icon: 'wheat-off' },
      { label: t('pet.chronic'), value: card.value.chronic_conditions, icon: 'activity' },
      { label: t('pet.temperament'), value: card.value.temperament, icon: 'smile' },
      { label: t('lost.approach'), value: card.value.emergency_instructions, icon: 'shield-alert' },
      { label: t('pet.vet'), value: card.value.health?.doctor?.name, icon: 'stethoscope' },
      { label: t('care.notes'), value: card.value.stay.notes, icon: 'notebook-pen' },
    ]
  : [])
usePageSeo(() => card.value && { title: t('care.title', { name: card.value.name }), hidden: true })
</script>

<template>
  <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
    <ShellLogo class="self-center" />
    <UiAsync
      :loading="loading"
      :error="error"
      :rows="4"
      @retry="refresh"
    >
      <template v-if="card">
        <PetPassport
          :pet="card"
          heading="h1"
          eager
        >
          <PetStrip
            icon="hand-heart"
            :title="$t('care.with', { name: card.stay.caretaker_name })"
            :sub="$t('care.until', { date: date(card.stay.ends_on) })"
          />
        </PetPassport>
        <UiButton
          v-if="card.phone"
          :to="`tel:${card.phone}`"
          size="lg"
          icon="phone"
        >
          {{ $t('scan.call') }}
        </UiButton>
        <UiPanel
          :title="$t('care.guide')"
          icon="clipboard-list"
        >
          <UiFacts :facts="facts" />
        </UiPanel>
      </template>
    </UiAsync>
  </div>
</template>
