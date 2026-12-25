<script setup lang="ts">
/** A button of the top bar with the number of new things behind it. */
defineProps<{ to: string, icon: string, label: string, count: number }>()
</script>

<template>
  <span class="relative">
    <UiButton
      :to="to"
      tone="ghost"
      :icon="icon"
      :label="label"
    />
    <span
      v-if="count"
      class="pointer-events-none absolute end-0.5 top-0.5 grid h-5.5 min-w-5.5 place-items-center rounded-full border-2 border-card bg-red px-1 text-xs font-bold text-white tabular-nums"
    >{{ count > 99 ? '99+' : count }}</span>
  </span>
</template>
