<script setup lang="ts">
import type { Query } from '#layers/core/shared/types/api'

/** Posts of anyone and anything: the feed, a group, a person, a pet, an organization. */
const props = defineProps<{ query?: Query, title?: string, body?: string, client?: boolean }>()
const list = useList(() => openApi.feed, { query: () => ({ per_page: 12, ...props.query }), client: props.client })
const grid = useTemplateRef('grid')
useSeenPosts(grid, list.items)
/** A signed-in reader sees their own likes, which the shared page cannot know. */
const { me } = useSession()
watch(me, now => now && list.refresh())
defineExpose({ refresh: list.refresh })
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="message-circle-heart"
    :title="title ?? $t('social.no_posts')"
    :body="body"
    tall
    @retry="list.refresh"
  >
    <div
      ref="grid"
      class="grid gap-3 md:grid-cols-2 md:gap-4.5 lg:grid-cols-3"
    >
      <SocialPostItem
        v-for="post in list.items.value"
        :key="post.id"
        :data-post="post.id"
        :post="post"
        @changed="list.refresh"
      />
    </div>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
