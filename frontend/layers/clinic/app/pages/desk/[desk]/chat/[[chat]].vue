<script setup lang="ts">
definePageMeta({ needs: 'account', key: 'desk-chat', full: 'chat' })
const { id, data: desk } = useDesk()
</script>

<template>
  <ChatBoard
    v-if="desk"
    :base="`/desk/${id}/chat`"
    :place="desk.type === 'organization' ? desk.profile_id : undefined"
  />
</template>
