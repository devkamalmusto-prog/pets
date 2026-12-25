<script setup lang="ts">
defineProps<{ title?: string, icon?: string }>()
</script>

<template>
  <section class="flex flex-col gap-4 rounded-panel bg-card p-4 line-inset md:p-6">
    <header
      v-if="title || $slots.actions"
      class="flex flex-wrap items-center gap-3"
    >
      <UiIcon
        v-if="icon"
        :name="icon"
        :size="30"
        class="text-brand"
      />
      <h2 class="flex-1 text-xl md:text-2xl">
        {{ title }}
      </h2>
      <slot name="actions" />
    </header>
    <slot />
  </section>
</template>
