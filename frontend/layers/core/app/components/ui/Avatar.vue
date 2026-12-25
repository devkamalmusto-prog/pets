<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'

/** Round picture of a person, a pet or an organization, with an icon when there is none. */
const { size = 48, media = null, icon = 'user', ring } = defineProps<{ media?: Media | null, name?: string, icon?: string, size?: number, ring?: 'mint' | 'amber' | 'red' }>()
const RINGS = { mint: 'border-mint', amber: 'border-amber', red: 'border-red' }
</script>

<template>
  <span
    class="grid shrink-0 place-items-center overflow-hidden rounded-full bg-well text-brand"
    :class="ring && ['border-3', RINGS[ring]]"
    :style="{ width: `${size}px`, height: `${size}px` }"
  >
    <img
      v-if="media"
      :src="media.thumb_url ?? media.url"
      :alt="name ?? ''"
      :width="size"
      :height="size"
      loading="lazy"
      decoding="async"
      class="size-full"
    >
    <UiIcon
      v-else
      :name="icon"
      :size="Math.round(size * 0.58)"
    />
  </span>
</template>
