<script setup lang="ts">
import type { Prescription } from '#layers/core/shared/types/pets'

/** What to give, how much, how often and how. The same list on a record and on a prescription. */
defineProps<{ medicines: Prescription[] }>()
const { t } = useI18n()
const doses = (one: Prescription) => [
  one.dose,
  one.times_per_day && t('medicine.times', { n: one.times_per_day }, one.times_per_day),
  one.days && t('medicine.for_days', { n: one.days }, one.days),
].filter(Boolean).join(' · ')
</script>

<template>
  <ol class="grid gap-2.5 md:grid-cols-2 print:grid-cols-1">
    <li
      v-for="(one, index) in medicines"
      :key="index"
      class="flex items-start gap-3 rounded-2xl bg-page p-3.5 print:shadow-[inset_0_0_0_1px_#ccc]"
    >
      <UiWell
        icon="pill"
        :size="48"
      />
      <div class="min-w-0">
        <b
          class="block text-[1.0625rem]"
          dir="auto"
        >{{ one.name }}</b>
        <span class="text-mute">{{ doses(one) }}</span>
        <p
          v-if="one.how"
          class="mt-1 font-bold text-brand"
          dir="auto"
        >
          {{ one.how }}
        </p>
      </div>
    </li>
  </ol>
</template>
