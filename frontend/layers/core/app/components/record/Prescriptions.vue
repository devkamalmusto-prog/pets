<script setup lang="ts">
import type { Prescription } from '#layers/core/shared/types/pets'

/** Medicines of one record, a line for each. With times and days, each joins the pet's schedule. */
const form = inject(FORM)!
const rows = computed(() => form.values.prescriptions as Prescription[])
const change = (next: typeof rows.value) => form.change('prescriptions', next)
const edit = (at: number, part: Partial<Prescription>) => change(rows.value.map((row, index) => index === at ? { ...row, ...part } : row))
const count = (value: unknown) => Number.parseInt(String(value ?? '')) || null
</script>

<template>
  <fieldset class="flex flex-col gap-2">
    <legend class="mb-2 font-bold">
      {{ $t('record.medicines') }}
    </legend>
    <div
      v-for="(row, index) in rows"
      :key="index"
      class="flex items-start gap-2"
    >
      <div class="grid flex-1 gap-2 sm:grid-cols-2 lg:grid-cols-[2fr_2fr_1fr_1fr] rounded-2xl bg-page p-2.5">
        <UiText
          :model-value="row.name"
          icon="pill"
          :length="120"
          :placeholder="$t('record.medicine')"
          @update:model-value="edit(index, { name: String($event ?? '') })"
        />
        <UiText
          :model-value="row.dose"
          icon="clock"
          :length="120"
          :placeholder="$t('record.dose')"
          @update:model-value="edit(index, { dose: String($event ?? '') })"
        />
        <UiText
          :model-value="row.times_per_day ?? ''"
          type="number"
          mode="numeric"
          icon="alarm-clock-check"
          :placeholder="$t('medicine.times_label')"
          @update:model-value="edit(index, { times_per_day: count($event) })"
        />
        <UiText
          :model-value="row.days ?? ''"
          type="number"
          mode="numeric"
          icon="calendar-days"
          :placeholder="$t('medicine.days_label')"
          @update:model-value="edit(index, { days: count($event) })"
        />
        <UiText
          :model-value="row.how ?? ''"
          icon="hand-heart"
          :length="200"
          class="sm:col-span-2 lg:col-span-4"
          :placeholder="$t('record.how_hint')"
          @update:model-value="edit(index, { how: String($event ?? '') })"
        />
      </div>
      <UiButton
        tone="ghost"
        icon="trash-2"
        class="text-red"
        :label="$t('common.delete')"
        @click="change(rows.filter((_, at) => at !== index))"
      />
    </div>
    <UiButton
      v-if="rows.length < 15"
      tone="soft"
      size="sm"
      icon="plus"
      class="self-start"
      @click="change([...rows, { name: '', dose: '' }])"
    >
      {{ $t('record.add_medicine') }}
    </UiButton>
  </fieldset>
</template>
