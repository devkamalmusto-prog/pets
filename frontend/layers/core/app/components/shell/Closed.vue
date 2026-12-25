<script setup lang="ts">
/** What visitors see while the team has the platform closed. */
const service = useSetup().of('service')
usePageSeo(() => null)
useSeoMeta({ robots: 'noindex' })
if (import.meta.server) {
  setResponseStatus(useRequestEvent()!, 503)
  useResponseHeader('Retry-After').value = '600'
}
</script>

<template>
  <main class="grid min-h-dvh place-items-center p-4">
    <div class="flex flex-col items-center gap-6">
      <ShellLogo />
      <UiEmpty
        heading="h1"
        icon="wrench"
        :title="$t('errors.closed_title')"
        :body="service.message ?? $t('errors.closed_body')"
      >
        <UiButton
          icon="rotate-cw"
          @click="reloadNuxtApp()"
        >
          {{ $t('common.retry') }}
        </UiButton>
      </UiEmpty>
    </div>
  </main>
</template>
