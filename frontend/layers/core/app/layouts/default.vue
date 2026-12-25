<script setup lang="ts">
const { area } = useNav()
const route = useRoute()
/** On a phone the page fills the whole screen under the top bar. */
const full = computed(() => !!route.meta.full && !!route.params[route.meta.full])
</script>

<template>
  <div
    class="flex min-h-dvh flex-col"
    :class="{ 'max-md:h-dvh': full }"
  >
    <a
      href="#main"
      class="sr-only z-50 rounded-control bg-brand p-3 font-bold text-white focus:not-sr-only focus:fixed focus:start-3 focus:top-3"
    >{{ $t('nav.skip') }}</a>
    <ShellBanner />
    <ShellTop />
    <main
      id="main"
      class="wrap flex flex-1 flex-col gap-4 py-4 md:gap-5 md:py-6"
      :class="{ 'max-md:min-h-0 max-md:p-0': full }"
    >
      <slot />
    </main>
    <ShellFooter v-if="area === 'site'" />
    <template v-if="!full">
      <!-- Room for the phone bar -->
      <div class="no-print h-[calc(84px+env(safe-area-inset-bottom))] md:hidden" />
      <ShellBar />
    </template>
  </div>
</template>
