<script setup lang="ts">
definePageMeta({ needs: 'users.manage' })
const { t } = useI18n()
const TABS = [['accounts', 'users'], ['pets', 'paw-print']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`admin.${key}`) })))
usePageSeo(() => ({ title: t('nav.users'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.users')"
    icon="users"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.users')"
    />
    <AdminPets v-if="tab === 'pets'" />
    <AdminAccounts v-else />
  </UiPanel>
</template>
