<script setup lang="ts">
import type { Stars } from '#layers/core/shared/types/ratings'

/** The average in one small tag. Shows nothing until someone rated. */
defineProps<{ rating: Stars | null }>()
const { number } = useFormat()
</script>

<template>
  <UiTag
    v-if="rating"
    tone="amber"
    icon="star"
    :title="$t('rating.of', { n: rating.count }, rating.count)"
  >
    <b class="tabular-nums">{{ number(rating.stars) }}</b>
    <span class="font-medium tabular-nums">({{ rating.count }})</span>
  </UiTag>
</template>
