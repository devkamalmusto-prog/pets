<script setup lang="ts">
/** Messages and notifications: what was sent, what goes out by itself, and the services behind them. */
definePageMeta({ needs: 'messaging.manage' })
const { t } = useI18n()

const TABS = [['sent', 'megaphone'], ['kinds', 'bell'], ['push', 'bell-ring'], ['mail', 'mail'], ['sms', 'message-square-more']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`messaging.tab.${key}`) })))
const { data, loading, error, refresh } = useQuery(() => adminApi.messaging, { client: true })
/** Saved settings open a fresh form, so a secret just typed does not stay on screen. */
const version = ref(0)
const renew = () => refresh().then(() => version.value++)

usePageSeo(() => ({ title: t('nav.messaging'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.messaging')"
    icon="bell"
  >
    <UiButton
      to="/admin/messaging/new"
      icon="megaphone"
    >
      {{ $t('messaging.new') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.messaging')"
    />
    <AdminBroadcasts v-if="tab === 'sent'" />
    <AdminNoticeKinds v-else-if="tab === 'kinds'" />
    <UiAsync
      v-else
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <AdminChannel
        v-if="data"
        :key="`${tab}-${version}`"
        :channel="tab"
        :messaging="data"
        @saved="renew"
      />
    </UiAsync>
  </UiPanel>
</template>
