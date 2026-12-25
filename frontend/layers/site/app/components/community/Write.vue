<script setup lang="ts">
/** Writes a comment, or a reply under one. */
const props = defineProps<{ postId: string, parent?: string }>()
const emit = defineEmits<{ sent: [] }>()
const { t } = useI18n()
const { me } = useSession()
const signedIn = useSignedIn()
const form = useForm({
  to: () => communityApi.comments(props.postId),
  initial: () => ({ body: '', parent_id: props.parent ?? null }),
  required: ['body'],
})
const send = () => signedIn(async () => {
  if (!await form.submit({ title: t(props.parent ? 'feed.reply_ask' : 'feed.comment_ask'), yes: t('social.publish_yes'), icon: 'message-circle' })) return
  form.reset({ body: '', parent_id: props.parent ?? null })
  emit('sent')
})
</script>

<template>
  <UiForm
    :form="form"
    @submit="send"
  >
    <UiArea
      name="body"
      :rows="2"
      :length="600"
      :label="$t(parent ? 'feed.your_reply' : 'feed.your_comment')"
    />
    <UiButton
      type="submit"
      icon="send"
      :disabled="!!me && !form.ready.value"
    >
      {{ $t(me ? 'common.send' : 'feed.sign_in_comment') }}
    </UiButton>
  </UiForm>
</template>
