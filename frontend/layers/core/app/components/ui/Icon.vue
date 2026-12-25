<script setup lang="ts">
/** An unknown name still shows an animal, never a gap. */
const props = withDefaults(defineProps<{ name: string, size?: number | string }>(), { size: 24 })
const shape = computed(() => icons[props.name as IconName] ?? icons['paw-print'])
</script>

<template>
  <component
    :is="shape"
    :size="size"
    :stroke-width="1.85"
    aria-hidden="true"
  />
</template>
