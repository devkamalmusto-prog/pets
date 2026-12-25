<script setup lang="ts">
useSiteHead()

/** While the platform is closed only the team gets in, through the sign-in page. */
const service = useSetup().of('service')
const { can } = useSession()
const route = useRoute()
const closed = computed(() => service.value.closed && !can('admin.view') && !/\/login$/.test(route.path))
</script>

<template>
  <NuxtLoadingIndicator
    color="var(--color-mint)"
    :height="4"
    :throttle="80"
  />
  <ShellClosed v-if="closed" />
  <NuxtLayout v-else>
    <NuxtPage />
  </NuxtLayout>
  <ShellLive />
  <UiConfirmHost />
  <UiToastHost />
</template>
