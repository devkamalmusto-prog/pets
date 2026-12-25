<script setup lang="ts">
useSiteHead()
</script>

<template>
  <NuxtLoadingIndicator
    color="var(--color-mint)"
    :height="4"
    :throttle="80"
  />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
  <UiConfirmHost />
  <UiToastHost />
</template>
