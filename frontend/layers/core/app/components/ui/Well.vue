<script setup lang="ts">
/** Coloured tile that carries a large icon. */
const { size = 52, tone = 'brand' } = defineProps<{ icon: string, size?: number, tone?: 'brand' | 'mint' | 'red' | 'amber' | 'light' | 'solid' }>()
const TONES = {
  brand: 'bg-well text-brand',
  mint: 'bg-mint-well text-mint-ink',
  red: 'bg-red-well text-red',
  amber: 'bg-amber-well text-amber-ink',
  light: 'bg-white/15 text-white',
  solid: 'bg-brand text-white',
}
</script>

<template>
  <span
    class="grid shrink-0 place-items-center"
    :class="TONES[tone]"
    :style="{ width: `${size}px`, height: `${size}px`, borderRadius: `${Math.round(size * 0.3)}px` }"
  >
    <UiIcon
      :name="icon"
      :size="Math.round(size * 0.58)"
    />
  </span>
</template>
