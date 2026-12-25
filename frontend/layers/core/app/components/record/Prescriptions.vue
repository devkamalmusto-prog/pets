<script setup lang="ts">
/** Medicines of one record, a line for each. */
const form = inject(FORM)!
const rows = computed(() => form.values.prescriptions as { name: string, dose: string | null }[])
const change = (next: typeof rows.value) => form.change('prescriptions', next)
const edit = (at: number, part: 'name' | 'dose', text: unknown) => change(rows.value.map((row, index) => index === at ? { ...row, [part]: String(text ?? '') } : row))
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
      <div class="grid flex-1 gap-2 sm:grid-cols-2">
        <UiText
          :model-value="row.name"
          icon="pill"
          :length="120"
          :placeholder="$t('record.medicine')"
          @update:model-value="edit(index, 'name', $event)"
        />
        <UiText
          :model-value="row.dose"
          icon="clock"
          :length="120"
          :placeholder="$t('record.dose')"
          @update:model-value="edit(index, 'dose', $event)"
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
