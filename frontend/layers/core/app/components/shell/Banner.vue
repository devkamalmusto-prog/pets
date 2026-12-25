<script setup lang="ts">
import { UiLink } from '#components'

/** One line above everything, switched on in the admin area. */
const banner = useSetup().of('banner')
</script>

<template>
  <component
    :is="banner.link ? UiLink : 'p'"
    v-if="banner.on && banner.text"
    v-bind="banner.link ? { to: banner.link } : {}"
    class="no-print flex items-center justify-center gap-2.5 bg-mint px-4 py-2.5 text-center font-bold text-deep"
    :class="{ 'hover:bg-mint-2': banner.link }"
  >
    <UiIcon name="megaphone" />
    {{ banner.text }}
  </component>
</template>
