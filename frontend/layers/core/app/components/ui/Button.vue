<script setup lang="ts">
import { UiLink } from '#components'

const { tone = 'brand', size = 'md', type = 'button', to, disabled, busy } = defineProps<{
  tone?: 'brand' | 'soft' | 'line' | 'mint' | 'red' | 'ghost' | 'light'
  size?: 'sm' | 'md' | 'lg'
  type?: 'button' | 'submit'
  icon?: string
  to?: string
  /** Shows the icon alone and speaks this text to screen readers. */
  label?: string
  disabled?: boolean
  busy?: boolean
}>()

const TONES = {
  brand: 'bg-brand text-white hover:bg-brand-2',
  soft: 'bg-well text-brand hover:bg-well-2',
  line: 'bg-card text-brand shadow-[inset_0_0_0_2px_var(--color-line)] hover:shadow-[inset_0_0_0_2px_var(--color-brand)]',
  mint: 'bg-mint text-[#17042b] hover:bg-mint-2',
  red: 'bg-red text-white hover:bg-red-2',
  ghost: 'text-brand hover:bg-well',
  light: 'bg-white text-brand hover:bg-well',
}
const SIZES = { sm: 'min-h-11 px-3.5 rounded-xl text-[15px]', md: 'min-h-12 px-5 rounded-control', lg: 'min-h-14 px-3.5 rounded-2xl md:px-7 md:text-lg' }
const SQUARE = { sm: 'size-11 rounded-xl', md: 'size-12 rounded-control', lg: 'size-14 rounded-2xl' }
const ICONS = { sm: 22, md: 24, lg: 28 }

const off = computed(() => disabled || busy)
const link = computed(() => to && !off.value ? to : undefined)
</script>

<template>
  <component
    :is="link ? UiLink : 'button'"
    v-bind="link ? { to: link } : { type, disabled: off }"
    :aria-label="label"
    :title="label"
    class="inline-flex shrink-0 items-center justify-center gap-2.5 whitespace-nowrap font-bold transition-[background-color,box-shadow] duration-100 disabled:bg-[#ece6f2] disabled:text-[#776a86] disabled:shadow-none"
    :class="[TONES[tone], label ? SQUARE[size] : SIZES[size]]"
  >
    <UiIcon
      v-if="busy || icon"
      :name="busy ? 'loader-circle' : icon!"
      :size="label ? ICONS[size] + 3 : ICONS[size]"
      :class="{ 'animate-spin': busy }"
    />
    <slot />
  </component>
</template>
