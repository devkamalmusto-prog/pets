<script setup lang="ts">
/** Link that keeps the reader's language. Full addresses open in a new tab. */
const props = defineProps<{ to: string }>()
const localePath = useLocalePath()
const outside = computed(() => /^(https?:|tel:|mailto:)/.test(props.to))
</script>

<template>
  <a
    v-if="outside"
    :href="to"
    :target="to.startsWith('http') ? '_blank' : undefined"
    rel="noopener"
  ><slot /></a>
  <NuxtLink
    v-else
    :to="localePath(to)"
  >
    <slot />
  </NuxtLink>
</template>
