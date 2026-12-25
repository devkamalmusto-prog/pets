<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const missing = computed(() => props.error.statusCode === 404)
</script>

<template>
  <NuxtLayout>
    <UiEmpty
      :icon="missing ? 'paw-print' : 'cloud-off'"
      :title="$t(missing ? 'errors.missing_title' : 'errors.broken_title')"
      :body="$t(missing ? 'errors.missing_body' : 'errors.broken_body')"
      class="my-16"
    >
      <UiButton
        icon="house"
        @click="clearError({ redirect: $localePath('/') })"
      >
        {{ $t('nav.home') }}
      </UiButton>
    </UiEmpty>
  </NuxtLayout>
</template>
