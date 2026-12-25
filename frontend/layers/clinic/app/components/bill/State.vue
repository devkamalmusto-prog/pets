<script setup lang="ts">
import type { BillState } from '#layers/core/shared/types/clinic'

defineProps<{ state: BillState }>()
</script>

<template>
  <UiTag
    :tone="BILL_STATE[state].tone"
    :icon="BILL_STATE[state].icon"
  >
    {{ $t(`bill.state.${state}`) }}
  </UiTag>
</template>
