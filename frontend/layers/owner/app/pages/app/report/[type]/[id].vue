<script setup lang="ts">
/** Telling the team about a post or a comment. */
definePageMeta({ needs: 'account' })
const { params, query } = useRoute()
const { t } = useI18n()
const type = params.type === 'comment' ? 'comment' : 'post'
const id = String(params.id)
const back = `/community/${type === 'post' ? id : typeof query.post === 'string' ? query.post : ''}`
const leave = useLeave()
usePageSeo(() => ({ title: t('social.report_title'), hidden: true }))
</script>

<template>
  <UiSheet
    icon="flag"
    :back="back"
    :title="$t('social.report_title')"
    :sub="$t('social.report_sub')"
  >
    <SocialReportForm
      :type="type"
      :target="id"
      @saved="leave(back)"
    />
  </UiSheet>
</template>
