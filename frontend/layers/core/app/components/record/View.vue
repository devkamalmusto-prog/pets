<script setup lang="ts">
import type { MedicalRecord } from '#layers/core/shared/types/pets'

const props = defineProps<{ record: MedicalRecord }>()
const { t } = useI18n()
const { date, weight, number } = useFormat()

const facts = computed(() => [
  { label: t('record.on'), value: date(props.record.recorded_on), icon: 'calendar-days' },
  { label: t('record.next_on'), value: date(props.record.next_due_on), icon: 'calendar-clock' },
  { label: t('pet.vet'), value: props.record.doctor?.name, icon: 'stethoscope' },
  { label: t('record.weight'), value: props.record.weight_kg ? weight(props.record.weight_kg) : null, icon: 'weight' },
  { label: t('record.temperature'), value: props.record.temperature ? t('unit.celsius', { n: number(props.record.temperature) }) : null, icon: 'thermometer' },
  { label: t('record.reason'), value: props.record.visit_reason, icon: 'circle-help' },
  { label: t('record.symptoms'), value: props.record.symptoms, icon: 'activity' },
  { label: t('record.diagnosis'), value: props.record.diagnosis, icon: 'clipboard-check' },
  { label: t('record.notes'), value: props.record.notes, icon: 'notebook-pen' },
])
</script>

<template>
  <div class="flex flex-col gap-4">
    <UiTag
      :tone="record.sealed ? 'mint' : 'soft'"
      :icon="record.sealed ? 'shield-check' : 'pencil'"
      class="self-start"
    >
      {{ $t(record.sealed ? 'record.sealed_long' : 'record.by_owner') }}
    </UiTag>
    <UiFacts :facts="facts" />
    <section
      v-if="record.prescriptions.length"
      class="flex flex-col gap-2.5"
    >
      <h3 class="flex flex-wrap items-center gap-2 text-lg">
        <span class="flex-1">{{ $t('record.medicines') }}</span>
        <UiButton
          v-if="record.rx_url"
          tone="soft"
          size="sm"
          icon="printer"
          :to="record.rx_url"
        >
          {{ $t('rx.open') }}
        </UiButton>
      </h3>
      <RecordMedicines :medicines="record.prescriptions" />
    </section>
    <section
      v-if="record.advice"
      class="rounded-2xl bg-mint-well p-4"
    >
      <h3 class="flex items-center gap-2 text-lg text-mint-ink">
        <UiIcon
          name="house-heart"
          :size="26"
        />{{ $t('record.advice') }}
      </h3>
      <p
        class="mt-1 whitespace-pre-line"
        dir="auto"
      >
        {{ record.advice }}
      </p>
    </section>
    <div
      v-if="record.attachments.length"
      class="flex flex-wrap gap-2.5"
    >
      <a
        v-for="file in record.attachments"
        :key="file.id"
        :href="file.url"
        target="_blank"
        rel="noopener"
        class="grid size-28 place-items-center overflow-hidden rounded-2xl bg-page text-brand hover:opacity-85"
        :aria-label="file.name ?? $t('record.files')"
      >
        <img
          v-if="file.thumb_url"
          :src="file.thumb_url"
          alt=""
          class="size-full"
        >
        <UiIcon
          v-else
          name="file-text"
          :size="44"
        />
      </a>
    </div>
    <slot />
  </div>
</template>
