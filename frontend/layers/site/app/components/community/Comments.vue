<script setup lang="ts">
import type { PostComment } from '#layers/core/shared/types/community'

const props = defineProps<{ postId: string }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const act = useAct()
const signedIn = useSignedIn()

const list = useList(() => openApi.comments(props.postId), { query: () => ({ per_page: 10 }) })
const answering = ref<string | null>(null)
const reply = (id: string) => signedIn(() => answering.value = answering.value === id ? null : id)

function refresh() {
  answering.value = null
  void list.refresh()
  emit('changed')
}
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
    <CommunityWrite
      :post-id="postId"
      @sent="refresh"
    />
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
          class="flex flex-col gap-2.5 rounded-tile bg-page p-3.5"
        >
          <CommunityComment
            :comment="comment"
            :post-id="postId"
            @remove="remove(comment)"
          />
          <ul
            v-if="comment.replies?.length"
            class="flex flex-col gap-3 border-s-2 border-well-2 ps-3.5"
          >
            <li
              v-for="one in comment.replies"
              :key="one.id"
              class="flex flex-col gap-2"
            >
              <CommunityComment
                :comment="one"
                :post-id="postId"
                @remove="remove(one)"
              />
            </li>
          </ul>
          <CommunityWrite
            v-if="answering === comment.id"
            :post-id="postId"
            :parent="comment.id"
            @sent="refresh"
          />
          <UiButton
            v-else
            tone="ghost"
            size="sm"
            icon="reply"
            class="self-start"
            @click="reply(comment.id)"
          >
            {{ $t('feed.reply') }}
          </UiButton>
        </li>
      </ul>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
