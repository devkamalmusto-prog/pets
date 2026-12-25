<script setup lang="ts">
const { rows = 3, tall = false } = defineProps<{ rows?: number, tall?: boolean }>()
</script>

<template>
  <div
    role="status"
    :aria-label="$t('common.loading')"
    class="grid animate-pulse gap-3"
    :class="{ 'sm:grid-cols-2 lg:grid-cols-4': tall }"
  >
    <span
      v-for="row in rows"
      :key="row"
      class="rounded-tile bg-well"
      :class="tall ? 'h-72' : 'h-17'"
    />
  </div>
</template>
