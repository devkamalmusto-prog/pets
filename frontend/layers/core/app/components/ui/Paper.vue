<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'

/** A document someone sent: a licence, a receipt. A picture shows here, a file opens beside it. */
defineProps<{ file?: Media | null, label: string, none: string }>()
</script>

<template>
  <a
    v-if="file"
    :href="file.url"
    target="_blank"
    rel="noopener"
    class="block overflow-hidden rounded-tile bg-page"
  >
    <img
      v-if="file.mime.startsWith('image/')"
      :src="file.url"
      :alt="label"
      class="max-h-80 w-full object-contain"
    >
    <span
      v-else
      class="flex items-center gap-3 p-4 font-bold text-brand"
    ><UiIcon
      name="file-text"
      :size="38"
    />{{ label }}</span>
  </a>
  <p
    v-else
    class="rounded-tile bg-amber-well p-4 font-bold text-amber-ink"
  >
    {{ none }}
  </p>
</template>
