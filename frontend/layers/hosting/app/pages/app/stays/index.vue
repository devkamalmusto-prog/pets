<script setup lang="ts">
definePageMeta({ needs: 'pets.manage' })
const { t } = useI18n()
const TABS = [['sent', 'paw-print'], ['hosting', 'house-heart']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`stay.${key}`) })))
const list = useList(() => hostingApi.stays, { client: true, query: () => ({ status: tab.value, per_page: 12 }) })
usePageSeo(() => ({ title: t('nav.stays'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.stays')"
    :sub="$t('stay.sub')"
    icon="house-heart"
  >
    <UiButton
      to="/app/stays/home"
      tone="soft"
      icon="hand-heart"
    >
      {{ $t('host.home') }}
    </UiButton>
    <UiButton
      to="/hosts"
      icon="search"
    >
      {{ $t('host.find') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.stays')"
    />
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="house-heart"
      :title="$t(`stay.none_${tab}`)"
      :body="$t(`stay.none_${tab}_body`)"
      @retry="list.refresh"
    >
      <UiRows>
        <StayRow
          v-for="row in list.items.value"
          :key="row.id"
          :stay="row"
        />
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
