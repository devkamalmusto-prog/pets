<script setup lang="ts">
import type { MedicalRecord } from '#layers/core/shared/types/pets'

defineProps<{ record: MedicalRecord }>()
defineEmits<{ open: [] }>()
const { date } = useFormat()
</script>

<template>
  <UiRow
    :icon="record.icon"
    :title="record.title"
    :sub="[$t(`record.kinds.${record.kind}`), record.doctor?.name].filter(Boolean).join(' · ')"
    :when="date(record.recorded_on)"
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
      @click="$emit('open')"
    />
  </UiRow>
</template>
