<script setup lang="ts">
definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const { params, query } = useRoute()
const isNew = params.id === 'new'
const { data, loading, error, refresh } = useQuery(() => controlApi.release(String(params.id)), { client: true, vital: true, when: () => !isNew })
const leave = useLeave()
usePageSeo(() => ({ title: t('control.group.releases'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control/releases"
    icon="smartphone"
    :title="isNew ? $t('control.release.new') : data?.version ?? ''"
    :sub="$t('control.about.releases')"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <AdminReleaseForm
        :release="data"
        :platform="query.platform === 'ios' ? 'ios' : 'android'"
        @saved="leave(`/admin/control/releases?tab=${data?.platform ?? query.platform ?? 'android'}`)"
      />
    </UiAsync>
  </UiSheet>
</template>
