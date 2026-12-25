<script setup lang="ts">
import type { Post } from '#layers/core/shared/types/community'

const { t } = useI18n()
const act = useAct()
const { ago } = useFormat()
const trashed = ref(false)
const writing = ref(false)
const list = useList(() => communityApi.mine, { client: true, query: () => ({ trashed: trashed.value ? 1 : null, per_page: 9 }) })

const restore = (post: Post) => act({ method: 'post', to: communityApi.restore(post.id), ask: { title: t('account.post_restore'), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && list.refresh())
const purge = (post: Post) => act({ method: 'delete', to: communityApi.purge(post.id), ask: { title: t('account.post_purge'), body: t('account.post_purge_body'), yes: t('common.purge'), icon: 'triangle-alert', tone: 'red' } }).then(done => done && list.refresh())
</script>

<template>
  <div class="flex flex-wrap gap-2">
    <UiButton
      :tone="trashed ? 'brand' : 'line'"
      icon="trash-2"
      :aria-pressed="trashed"
      @click="trashed = !trashed"
    >
      {{ $t('common.deleted') }}
    </UiButton>
    <UiButton
      class="ms-auto"
      icon="plus"
      @click="writing = true"
    >
      {{ $t('social.new_post') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="message-circle-heart"
    :title="$t(trashed ? 'account.no_deleted_posts' : 'social.no_posts')"
    @retry="list.refresh"
  >
    <UiRows v-if="trashed">
      <UiRow
        v-for="post in list.items.value"
        :key="post.id"
        icon="message-circle"
        :title="post.body"
        :sub="ago(post.created_at)"
      >
        <UiButton
          tone="soft"
          size="sm"
          icon="undo-2"
          @click="restore(post)"
        >
          {{ $t('common.restore') }}
        </UiButton>
        <UiButton
          tone="ghost"
          size="sm"
          icon="trash-2"
          class="text-red"
          :label="$t('common.purge')"
          @click="purge(post)"
        />
      </UiRow>
    </UiRows>
    <div
      v-else
      class="grid items-start gap-3 md:grid-cols-2 lg:grid-cols-3"
    >
      <SocialPostItem
        v-for="post in list.items.value"
        :key="post.id"
        :post="post"
        @changed="list.refresh"
      />
    </div>
    <UiPager :pager="list.pager" />
  </UiAsync>
  <SocialPostComposer
    v-if="writing"
    v-model="writing"
    @saved="list.refresh"
  />
</template>
