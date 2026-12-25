<script setup lang="ts">
import type { Bill } from '#layers/core/shared/types/clinic'

defineProps<{ bills: Bill[], base: string, /** Named by its client. Without it, by the place that wrote it. */ desk?: boolean }>()
const { syp, date } = useFormat()
</script>

<template>
  <UiRows>
    <UiRow
      v-for="row in bills"
      :key="row.id"
      icon="receipt"
      :tone="row.state === 'paid' ? 'mint' : 'brand'"
      :title="(desk ? row.client_name : row.practice?.name) ?? $t('bill.number', { n: row.number })"
      :sub="[$t('bill.number', { n: row.number }), row.pet?.name, syp(row.total)].filter(Boolean).join(' · ')"
      :when="date(row.issued_on)"
      :to="`${base}/${row.id}`"
    >
      <template #state>
        <BillState :state="row.state" />
      </template>
    </UiRow>
  </UiRows>
</template>
