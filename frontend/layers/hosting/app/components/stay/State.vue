<script setup lang="ts">
import type { StayStatus } from '#layers/core/shared/types/hosting'

defineProps<{ status: StayStatus }>()
</script>

<template>
  <UiTag
    :tone="STAY_STATUS[status].tone"
    :icon="STAY_STATUS[status].icon"
  >
    {{ $t(`stay.status.${status}`) }}
  </UiTag>
</template>
