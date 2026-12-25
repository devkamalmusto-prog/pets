<script setup lang="ts">
import type { PostComment } from '#layers/core/shared/types/community'

/** One comment, or one reply under it. */
defineProps<{ comment: PostComment, postId: string }>()
defineEmits<{ remove: [] }>()
const { ago } = useFormat()
</script>

<template>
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
      :to="comment.mine ? undefined : `/app/report/comment/${comment.id}?post=${postId}`"
      @click="comment.mine && $emit('remove')"
    />
  </SocialPersonLine>
  <p
    dir="auto"
    class="whitespace-pre-line break-words"
  >
    {{ comment.body }}
  </p>
</template>
