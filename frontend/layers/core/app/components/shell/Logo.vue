<script setup lang="ts">
/** "white" is for dark backgrounds and photos. */
defineProps<{ white?: boolean }>()
const { brand, picture } = useSetup()
</script>

<template>
  <UiLink
    to="/"
    class="flex shrink-0 items-center gap-2.5"
    :aria-label="$t('nav.home')"
  >
    <img
      :src="picture(white ? 'mark_white' : 'mark')"
      :alt="brand"
      width="320"
      height="302"
      class="h-10 w-auto object-contain md:h-13"
    >
    <img
      v-if="!white"
      :src="picture('word')"
      alt=""
      width="360"
      height="149"
      class="h-7 w-auto object-contain md:h-9"
    >
  </UiLink>
</template>
