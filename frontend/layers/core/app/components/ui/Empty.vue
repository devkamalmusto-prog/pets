<script setup lang="ts">
withDefaults(defineProps<{ icon: string, title: string, body?: string, heading?: 'h1' | 'h2' }>(), { heading: 'h2', body: undefined })
</script>

<template>
  <div class="mx-auto flex max-w-md flex-col items-center gap-3 p-4 py-8 text-center">
    <UiWell
      :icon="icon"
      :size="104"
    />
    <component
      :is="heading"
      class="text-[1.375rem]"
    >
      {{ title }}
    </component>
    <p
      v-if="body"
      class="text-mute"
    >
      {{ body }}
    </p>
    <slot />
  </div>
</template>
