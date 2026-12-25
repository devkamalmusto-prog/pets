<script setup lang="ts">
definePageMeta({ needs: 'admin.view' })
const { t } = useI18n()
const { can } = useSession()
const ALL = [['reports', 'flag', 'community.moderate'], ['ratings', 'star', 'community.moderate'], ['alerts', 'siren', 'emergency.monitor'], ['audit', 'history', 'audit.view']] as const
const mine = ALL.filter(([, , permission]) => can(permission))
const tab = useTab(() => mine.map(([key]) => key))
const tabs = computed(() => mine.map(([key, icon]) => ({ key, icon, label: t(`admin.${key}`) })))
usePageSeo(() => ({ title: t('nav.moderation'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.moderation')"
    icon="flag"
  />
  <UiPanel v-if="mine.length">
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.moderation')"
    />
    <AdminReports v-if="tab === 'reports'" />
    <AdminRatings v-else-if="tab === 'ratings'" />
    <AdminAlerts v-else-if="tab === 'alerts'" />
    <AdminAudit v-else />
  </UiPanel>
</template>
