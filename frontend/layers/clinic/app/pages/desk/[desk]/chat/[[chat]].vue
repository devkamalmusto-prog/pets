<script setup lang="ts">
definePageMeta({ needs: 'account', key: 'desk-chat', full: 'chat' })
const id = String(useRoute().params.desk)
const { data: desk } = useQuery(() => deskApi.one(id), { client: true, vital: true })
</script>

<template>
  <ChatBoard
    v-if="desk"
    :base="`/desk/${id}/chat`"
    :place="desk.type === 'organization' ? desk.profile_id : undefined"
  />
</template>
