<script setup lang="ts">
import type { BookingStatus } from '#layers/core/shared/types/clinic'

defineProps<{ status: BookingStatus }>()
</script>

<template>
  <UiTag
    :tone="BOOKING_STATUS[status].tone"
    :icon="BOOKING_STATUS[status].icon"
  >
    {{ $t(`booking.status.${status}`) }}
  </UiTag>
</template>
