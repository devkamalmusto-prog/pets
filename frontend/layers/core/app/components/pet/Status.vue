<script setup lang="ts">
import type { PetStatus } from '#layers/core/shared/types/pets'

defineProps<{ status: PetStatus }>()
</script>

<template>
  <UiTag
    :tone="PET_STATUS[status].tone"
    :icon="PET_STATUS[status].icon"
  >
    {{ $t(`pet.status.${status}`) }}
  </UiTag>
</template>
