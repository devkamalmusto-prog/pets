<script setup lang="ts">
/** "white" is for dark backgrounds and photos. */
defineProps<{ white?: boolean }>()
</script>

<template>
  <UiLink
    to="/"
    class="flex shrink-0 items-center gap-2.5"
    :aria-label="$t('nav.home')"
  >
    <img
      :src="white ? '/brand/mark-white.webp' : '/brand/mark.webp'"
      alt="Pety"
      width="320"
      height="302"
      class="h-10 w-auto md:h-13"
    >
    <img
      v-if="!white"
      src="/brand/word.webp"
      alt=""
      width="360"
      height="149"
      class="h-7 w-auto md:h-9"
    >
  </UiLink>
</template>
