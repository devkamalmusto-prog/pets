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
    <ul
      v-if="record.prescriptions.length"
      class="grid gap-2 md:grid-cols-2"
    >
      <li
        v-for="medicine in record.prescriptions"
        :key="medicine.name"
        class="flex items-center gap-3 rounded-2xl bg-page p-3"
      >
        <UiIcon
          name="pill"
          :size="28"
          class="text-brand"
        />
        <div>
          <b class="block">{{ medicine.name }}</b>
          <small class="text-sm text-mute">{{ [medicine.dose, medicine.times_per_day && $t('medicine.times', { n: medicine.times_per_day }, medicine.times_per_day), medicine.days && $t('medicine.days', { n: medicine.days }, medicine.days)].filter(Boolean).join(' · ') }}</small>
        </div>
      </li>
    </ul>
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
