<script setup lang="ts">
/** A page with one task on it: where you are, the way back, and one panel. */
defineProps<{ title: string, sub?: string | null, icon?: string, back?: string, wide?: boolean, bare?: boolean }>()
</script>

<template>
  <div
    class="mx-auto flex w-full flex-col gap-4 md:gap-5"
    :class="wide ? 'max-w-5xl' : 'max-w-2xl'"
  >
    <UiPageHead
      :title="title"
      :sub="sub ?? undefined"
      :icon="icon"
      :back="back"
    >
      <slot name="actions" />
    </UiPageHead>
    <slot v-if="bare" />
    <UiPanel v-else>
      <slot />
    </UiPanel>
  </div>
</template>
