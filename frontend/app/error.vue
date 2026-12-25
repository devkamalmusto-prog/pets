<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const { t } = useI18n()
const missing = computed(() => props.error.statusCode === 404)
// A page that fails never reaches app.vue.
useSiteHead()
usePageSeo(() => ({ title: t(missing.value ? 'errors.missing_title' : 'errors.broken_title'), hidden: true }))
</script>

<template>
  <NuxtLayout>
    <UiEmpty
      heading="h1"
      :icon="missing ? 'paw-print' : 'cloud-off'"
      :title="$t(missing ? 'errors.missing_title' : 'errors.broken_title')"
      :body="$t(missing ? 'errors.missing_body' : 'errors.broken_body')"
      class="my-16"
    >
      <UiButton
        v-if="!missing"
        icon="rotate-cw"
        @click="reloadNuxtApp()"
      >
        {{ $t('common.retry') }}
      </UiButton>
      <UiButton
        :tone="missing ? 'brand' : 'soft'"
        icon="house"
        @click="clearError({ redirect: $localePath('/') })"
      >
        {{ $t('nav.home') }}
      </UiButton>
    </UiEmpty>
  </NuxtLayout>
</template>
