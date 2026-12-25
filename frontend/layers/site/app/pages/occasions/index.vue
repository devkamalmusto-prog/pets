<script setup lang="ts">
import type { OccasionKind } from '#layers/core/shared/types/occasions'

const { t } = useI18n()
const { filters, query, active, clear } = useFilters(['species_id', 'governorate_id', 'city_id'])
const KINDS = ['all', ...Object.keys(OCCASION_KINDS)] as ('all' | OccasionKind)[]
const kind = useTab(() => KINDS, 'kind')
const tabs = computed(() => KINDS.map(key => ({ key, icon: key === 'all' ? 'calendar-days' : OCCASION_KINDS[key], label: t(key === 'all' ? 'common.all' : `occasion.kind.${key}`) })))
const list = useList(() => openApi.occasions, { query: () => ({ ...query(), kind: kind.value === 'all' ? null : kind.value, per_page: 12 }) })
usePageSeo(() => ({ title: t('occasion.page_title'), description: t('occasion.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('occasion.page_title')"
    :sub="$t('occasion.sub')"
    icon="party-popper"
  >
    <UiButton
      to="/app/occasions/new"
      icon="plus"
    >
      {{ $t('occasion.new') }}
    </UiButton>
  </UiPageHead>
  <UiTabs
    v-model="kind"
    :tabs="tabs"
    :label="$t('occasion.page_title')"
  />
  <UiFilters
    :filters="filters"
    :active="active"
    @clear="clear"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="party-popper"
    :title="$t('occasion.none')"
    :body="$t('occasion.none_body')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <OccasionCard
        v-for="occasion in list.items.value"
        :key="occasion.id"
        :occasion="occasion"
        :to="`/occasions/${occasion.slug}`"
      />
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
