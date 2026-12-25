<script setup lang="ts">
import type { MedicalRecord } from '#layers/core/shared/types/pets'

/** One record in a list. Its page opens from the title. */
defineProps<{ record: MedicalRecord, to: string }>()
const { date } = useFormat()
</script>

<template>
  <UiRow
    :icon="record.icon"
    :title="record.title"
    :sub="[$t(`record.kinds.${record.kind}`), record.doctor?.name].filter(Boolean).join(' · ')"
    :when="date(record.recorded_on)"
    :to="to"
  >
    <template #state>
      <UiTag
        :tone="record.sealed ? 'mint' : 'soft'"
        :icon="record.sealed ? 'shield-check' : 'pencil'"
      >
        {{ $t(record.sealed ? 'record.sealed' : 'record.by_owner') }}
      </UiTag>
    </template>
    <slot />
    <UiButton
      tone="ghost"
      size="sm"
      icon="eye"
      :label="$t('record.open', { title: record.title })"
      :to="to"
    />
  </UiRow>
</template>
