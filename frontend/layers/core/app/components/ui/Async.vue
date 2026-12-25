<script setup lang="ts">
/** The four states of anything loaded: waiting, failed, empty, ready. */
defineProps<{
  loading: boolean
  error?: unknown
  empty?: boolean
  icon?: string
  title?: string
  body?: string
  tall?: boolean
  rows?: number
}>()
defineEmits<{ retry: [] }>()
</script>

<template>
  <UiSkeleton
    v-if="loading"
    :tall="tall"
    :rows="rows"
  />
  <UiEmpty
    v-else-if="error"
    icon="cloud-off"
    :title="$t('errors.load_title')"
    :body="$t('errors.load_body')"
  >
    <UiButton
      icon="undo-2"
      tone="soft"
      @click="$emit('retry')"
    >
      {{ $t('common.retry') }}
    </UiButton>
  </UiEmpty>
  <UiEmpty
    v-else-if="empty"
    :icon="icon ?? 'paw-print'"
    :title="title ?? $t('common.nothing')"
    :body="body"
  >
    <slot name="empty" />
  </UiEmpty>
  <slot v-else />
</template>
