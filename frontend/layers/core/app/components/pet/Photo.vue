<script setup lang="ts">
import type { PetSummary } from '#layers/core/shared/types/pets'

/** A pet's picture, or the icon of its species. */
defineProps<{ pet: Pick<PetSummary, 'photo' | 'species' | 'name'>, eager?: boolean, full?: boolean }>()
</script>

<template>
  <div class="grid place-items-center overflow-hidden bg-[#f2e8fe] text-brand">
    <img
      v-if="pet.photo"
      :src="full ? pet.photo.url : pet.photo.thumb_url ?? pet.photo.url"
      :alt="pet.name"
      :width="pet.photo.width ?? 400"
      :height="pet.photo.height ?? 400"
      :loading="eager ? 'eager' : 'lazy'"
      :fetchpriority="eager ? 'high' : undefined"
      decoding="async"
      class="size-full object-[50%_20%]"
    >
    <UiIcon
      v-else
      :name="pet.species.icon"
      :size="104"
      class="max-h-[60%] max-w-[60%]"
    />
  </div>
</template>
