<script setup lang="ts">
/** "path" shares another page than the open one. */
const props = defineProps<{ title: string, path?: string }>()
const localePath = useLocalePath()
const { siteUrl } = useRuntimeConfig().public
const link = computed(() => props.path && new URL(localePath(props.path), siteUrl).href)
const share = useShare()
</script>

<template>
  <UiButton
    tone="line"
    icon="share-2"
    @click="share(title, link)"
  >
    {{ $t('common.share') }}
  </UiButton>
</template>
