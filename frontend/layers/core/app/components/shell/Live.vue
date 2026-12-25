<script setup lang="ts">
/** Keeps the live line open for whoever is signed in and says what arrives, on any page. */
const { me, unread } = useSession()
const live = useLive()
const chats = useUnreadChats()
const { say } = useToast()
const { t } = useI18n()
const route = useRoute()
const localePath = useLocalePath()

watch(() => me.value?.id, () => {
  live.follow()
  void chats.load()
}, { immediate: import.meta.client })

live.on('notice', ({ text, link }) => {
  unread.value++
  say(text, { link: { to: link, label: t('common.open') } })
  // The news is about the page in front of the person, so it shows there too.
  if (localePath(link.split('?')[0]!) === route.path) void refreshNuxtData()
})
live.on('message', ({ conversation_id, message }) => {
  if (message.sender.id === me.value?.id || route.path.endsWith(conversation_id)) return
  void chats.load()
  say(t('chat.arrived', { name: message.sender.name }), { link: { to: `/chat/${conversation_id}`, label: t('common.open') } })
})
</script>

<template>
  <i hidden />
</template>
