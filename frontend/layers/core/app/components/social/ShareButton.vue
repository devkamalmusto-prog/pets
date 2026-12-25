<script setup lang="ts">
defineProps<{ title: string, url?: string }>()
const share = useShare()
</script>

<template>
  <UiButton
    tone="line"
    icon="share-2"
    @click="share(title, url)"
  >
    {{ $t('common.share') }}
  </UiButton>
</template>
