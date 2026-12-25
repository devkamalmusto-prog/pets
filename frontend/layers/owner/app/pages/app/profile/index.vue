<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { me } = useSession()
const TABS = [['details', 'user'], ['security', 'key-round'], ['alerts', 'bell'], ['vet', 'stethoscope'], ['posts', 'message-circle-heart']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`account.${key}`) })))
usePageSeo(() => ({ title: t('nav.account'), hidden: true }))
</script>

<template>
  <UiPageHead
    v-if="me"
    :title="me.name"
    :sub="me.role.name"
    icon="user"
  >
    <UiButton
      v-if="!me.verified"
      to="/verify"
      tone="mint"
      icon="shield-check"
    >
      {{ $t('account.verify') }}
    </UiButton>
    <UiButton
      :to="`/people/${me.slug}`"
      tone="soft"
      icon="eye"
    >
      {{ $t('account.public') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.account')"
    />
    <AccountDetails v-if="tab === 'details'" />
    <AccountSecurity v-else-if="tab === 'security'" />
    <AccountAlerts v-else-if="tab === 'alerts'" />
    <AccountVet v-else-if="tab === 'vet'" />
    <AccountPosts v-else />
  </UiPanel>
</template>
