<script setup lang="ts">
defineProps<{ icon: string, title: string, body?: string }>()
</script>

<template>
  <div class="mx-auto flex max-w-md flex-col items-center gap-3 p-4 py-8 text-center">
    <UiWell
      :icon="icon"
      :size="104"
    />
    <h2 class="text-[22px]">
      {{ title }}
    </h2>
    <p
      v-if="body"
      class="text-mute"
    >
      {{ body }}
    </p>
    <slot />
  </div>
</template>
