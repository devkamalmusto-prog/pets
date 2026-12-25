<script setup lang="ts">
/** The one line on the card that says what matters now. */
defineProps<{ icon: string, title: string, sub?: string }>()
</script>

<template>
  <div class="flex items-center gap-3.5 rounded-[18px] bg-white/13 px-3.5 py-3">
    <UiIcon
      :name="icon"
      :size="38"
    />
    <div class="min-w-0 flex-1">
      <b class="block text-[1.0625rem] leading-tight">{{ title }}</b>
      <small
        v-if="sub"
        class="text-sm text-white/85"
      >{{ sub }}</small>
    </div>
    <slot />
  </div>
</template>
