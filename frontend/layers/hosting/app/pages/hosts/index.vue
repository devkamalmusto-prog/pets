<script setup lang="ts">
const { t } = useI18n()
const TABS = [['hosts', 'house-heart'], ['calls', 'megaphone']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`host.${key}`) })))
const { filters, query, active, clear } = useFilters(['q', 'governorate_id', 'city_id', 'species_id', 'comfort', 'rating', 'sort', 'free', 'lat', 'lng', 'km'])
const hosts = useList(() => openApi.hosts, {
  when: () => tab.value === 'hosts',
  query: () => {
    const { comfort, ...rest } = query()
    return { ...rest, 'comforts[0]': comfort, 'per_page': 12 }
  },
})
const calls = useList(() => openApi.stayCalls, { when: () => tab.value === 'calls', query: () => ({ species_id: filters.species_id, governorate_id: filters.governorate_id, city_id: filters.city_id, per_page: 12 }) })
const few = reactive(useFilters(['governorate_id', 'city_id', 'species_id']))

usePageSeo(() => ({ title: t('host.title'), description: t('host.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('host.title')"
    :sub="$t('host.sub')"
    icon="house-heart"
  >
    <UiButton
      to="/app/stays/home"
      tone="soft"
      icon="hand-heart"
    >
      {{ $t('host.become') }}
    </UiButton>
    <UiButton
      to="/app/stays/new"
      icon="megaphone"
    >
      {{ $t('stay.call') }}
    </UiButton>
  </UiPageHead>
  <UiTabs
    v-model="tab"
    :tabs="tabs"
    :label="$t('host.title')"
  />
  <template v-if="tab === 'hosts'">
    <UiFilters
      :filters="filters"
      :active="active"
      :sorts="['rating', 'price', 'newest', 'nearest']"
      :placeholder="$t('host.search')"
      @clear="clear"
    />
    <UiAsync
      :loading="hosts.loading.value"
      :error="hosts.error.value"
      :empty="hosts.empty.value"
      icon="house-heart"
      :title="$t('host.none')"
      :body="$t('host.none_body')"
      tall
      @retry="hosts.refresh"
    >
      <UiGrid>
        <HostTile
          v-for="host in hosts.items.value"
          :key="host.id"
          :host="host"
        />
      </UiGrid>
      <UiPager :pager="hosts.pager" />
    </UiAsync>
  </template>
  <template v-else>
    <UiFilters
      :filters="few.filters"
      :active="few.active"
      @clear="few.clear"
    />
    <UiPanel>
      <UiAsync
        :loading="calls.loading.value"
        :error="calls.error.value"
        :empty="calls.empty.value"
        icon="megaphone"
        :title="$t('stay.no_calls')"
        :body="$t('stay.no_calls_body')"
        @retry="calls.refresh"
      >
        <UiRows>
          <StayRow
            v-for="row in calls.items.value"
            :key="row.id"
            open
            :stay="row"
          >
            <UiButton
              :to="`/app/stays/${row.id}`"
              tone="mint"
              size="sm"
              icon="hand-heart"
            >
              {{ $t('stay.offer') }}
            </UiButton>
          </StayRow>
        </UiRows>
        <UiPager :pager="calls.pager" />
      </UiAsync>
    </UiPanel>
  </template>
</template>
