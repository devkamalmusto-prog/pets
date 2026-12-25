<script setup lang="ts">
defineProps<{ title: string, sub?: string, icon?: string }>()
</script>

<template>
  <header class="flex flex-wrap items-center gap-3">
    <UiWell
      v-if="icon"
      :icon="icon"
      :size="60"
    />
    <div class="min-w-40 flex-1">
      <h1 class="text-2xl md:text-[30px]">
        {{ title }}
      </h1>
      <p
        v-if="sub"
        class="text-mute"
      >
        {{ sub }}
      </p>
    </div>
    <slot />
  </header>
</template>
