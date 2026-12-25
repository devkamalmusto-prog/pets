<script setup lang="ts">
/** Five stars, filled up to the given one. */
defineProps<{ stars: number, size?: number }>()
</script>

<template>
  <span
    class="inline-flex gap-0.5"
    role="img"
    :aria-label="$t('rating.stars', { n: stars }, stars)"
  >
    <UiIcon
      v-for="n in 5"
      :key="n"
      name="star"
      :size="size ?? 22"
      :class="n <= stars ? 'text-amber [&_*]:fill-amber' : 'text-line'"
    />
  </span>
</template>
