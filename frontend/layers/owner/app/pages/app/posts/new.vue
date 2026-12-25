<script setup lang="ts">
/** Writing a post, alone or for a group or an organization. */
definePageMeta({ needs: 'account' })
const { query } = useRoute()
const { t } = useI18n()
const text = (name: string) => typeof query[name] === 'string' ? query[name] : undefined
const leave = useLeave()
usePageSeo(() => ({ title: t('social.new_post'), hidden: true }))
</script>

<template>
  <UiSheet
    icon="message-circle-heart"
    back="/community"
    :title="$t('social.new_post')"
    :sub="$t('social.new_post_sub')"
  >
    <SocialPostForm
      :group-id="text('group')"
      :organization-id="text('organization')"
      @saved="leave(`/community/${$event.id}`)"
    />
  </UiSheet>
</template>
