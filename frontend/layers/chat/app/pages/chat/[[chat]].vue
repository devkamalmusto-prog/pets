<script setup lang="ts">
definePageMeta({ needs: 'community.write', key: 'chat', full: 'chat' })
</script>

<template>
  <ChatBoard base="/chat" />
</template>
