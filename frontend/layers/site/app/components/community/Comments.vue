<script setup lang="ts">
import type { PostComment } from '#layers/core/shared/types/community'

const props = defineProps<{ postId: string }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { ago } = useFormat()
const { me } = useSession()
const act = useAct()
const signedIn = useSignedIn()

const list = useList(() => openApi.comments(props.postId), { query: () => ({ per_page: 10 }) })
const form = useForm({ to: () => communityApi.comments(props.postId), initial: () => ({ body: '' }), required: ['body'] })
const reporting = ref<string | null>(null)

function refresh() {
  void list.refresh()
  emit('changed')
}
const send = () => signedIn(async () => {
  if (!await form.submit({ title: t('feed.comment_ask'), yes: t('social.publish_yes'), icon: 'message-circle' })) return
  form.reset({ body: '' })
  refresh()
})
async function remove(comment: PostComment) {
  const done = await act({ method: 'delete', to: communityApi.comment(comment.id), ask: { title: t('feed.comment_delete'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } })
  if (done) refresh()
}
</script>

<template>
  <UiPanel
    :title="$t('social.comments')"
    icon="message-circle"
  >
    <UiForm
      :form="form"
      @submit="send"
    >
      <UiArea
        name="body"
        :rows="2"
        :length="600"
        :label="$t('feed.your_comment')"
      />
      <UiButton
        type="submit"
        icon="send"
        :disabled="!!me && !form.ready.value"
      >
        {{ $t(me ? 'common.send' : 'feed.sign_in_comment') }}
      </UiButton>
    </UiForm>
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="message-circle"
      :title="$t('feed.no_comments')"
      @retry="list.refresh"
    >
      <ul class="grid gap-3">
        <li
          v-for="comment in list.items.value"
          :key="comment.id"
          class="flex flex-col gap-2 rounded-tile bg-page p-3.5"
        >
          <SocialPersonLine
            :name="comment.person.name"
            :to="`/people/${comment.person.slug}`"
            :avatar="comment.person.avatar"
            :sub="ago(comment.created_at)"
          >
            <UiButton
              tone="ghost"
              size="sm"
              class="ms-auto"
              :class="{ 'text-red': comment.mine }"
              :icon="comment.mine ? 'trash-2' : 'flag'"
              :label="$t(comment.mine ? 'common.delete' : 'social.report')"
              @click="comment.mine ? remove(comment) : signedIn(() => reporting = comment.id)"
            />
          </SocialPersonLine>
          <p
            dir="auto"
            class="whitespace-pre-line break-words"
          >
            {{ comment.body }}
          </p>
        </li>
      </ul>
      <UiPager :pager="list.pager" />
    </UiAsync>
    <SocialReportDialog
      v-if="reporting"
      :model-value="true"
      type="comment"
      :target="reporting"
      @update:model-value="reporting = null"
    />
  </UiPanel>
</template>
