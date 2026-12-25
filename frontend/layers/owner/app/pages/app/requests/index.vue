<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const TABS = [['adoption', 'house-heart'], ['transfers', 'arrow-left-right'], ['family', 'heart'], ['pedigree', 'network']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`requests.${key}`) })))
usePageSeo(() => ({ title: t('nav.requests'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.requests')"
    icon="inbox"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.requests')"
    />
    <RequestsAdoption v-if="tab === 'adoption'" />
    <RequestsTransfers v-else-if="tab === 'transfers'" />
    <RequestsMatings v-else-if="tab === 'family'" />
    <RequestsPedigree v-else />
  </UiPanel>
</template>
