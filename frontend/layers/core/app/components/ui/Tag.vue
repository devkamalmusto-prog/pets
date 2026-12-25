<script setup lang="ts">
const { tone = 'soft' } = defineProps<{ tone?: 'soft' | 'mint' | 'solid' | 'amber' | 'red' | 'light', icon?: string }>()
const TONES = {
  soft: 'bg-well text-brand',
  mint: 'bg-mint-well text-mint-ink',
  solid: 'bg-mint text-[#17042b]',
  amber: 'bg-amber-well text-amber-ink',
  red: 'bg-red-well text-red',
  light: 'bg-white text-red',
}
</script>

<template>
  <span
    class="inline-flex h-8 w-fit shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3 text-sm font-bold"
    :class="TONES[tone]"
  >
    <UiIcon
      v-if="icon"
      :name="icon"
      :size="18"
    />
    <slot />
  </span>
</template>
