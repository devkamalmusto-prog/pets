<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: post, loading, error, refresh } = useQuery(() => openApi.post(id), { client: true, vital: true })
const leave = useLeave()
usePageSeo(() => ({ title: t('social.edit_post'), hidden: true }))
</script>

<template>
  <UiSheet
    icon="pencil"
    :back="`/community/${id}`"
    :title="$t('social.edit_post')"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <SocialPostForm
        v-if="post"
        :post="post"
        @saved="leave(`/community/${id}`)"
      />
    </UiAsync>
  </UiSheet>
</template>
