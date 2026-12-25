<script setup lang="ts">
import type { OrganizationKind } from '#layers/core/shared/types/directory'

const { t } = useI18n()
const { filters, query, active, clear } = useFilters(['q', 'governorate_id', 'city_id', 'service_id', 'rating', 'sort', 'emergency', 'open_now', 'bookable', 'lat', 'lng', 'km'])
const kinds = Object.keys(ORGANIZATION_KINDS) as OrganizationKind[]
const kind = useTab<'all' | OrganizationKind>(() => ['all', ...kinds], 'kind')
const tabs = computed(() => [
  { key: 'all' as const, label: t('common.all'), icon: 'paw-print' },
  ...kinds.map(key => ({ key, label: t(`directory.kinds.${key}`), icon: ORGANIZATION_KINDS[key] })),
])

const list = useList(() => openApi.organizations, { query: () => ({ ...query(), kind: kind.value === 'all' ? '' : kind.value }) })
const pins = computed(() => list.items.value.flatMap(row => row.branches.filter(branch => branch.address.location)
  .map(branch => ({ id: branch.id, label: [row.name, branch.name].filter(Boolean).join(' - '), to: `/directory/${row.slug}`, ...branch.address.location! }))))

usePageSeo(() => ({ title: kind.value === 'all' ? t('directory.title') : t(`directory.kinds.${kind.value}`), description: t('directory.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('directory.title')"
    icon="hospital"
  >
    <UiButton
      to="/vets"
      tone="soft"
      icon="stethoscope"
    >
      {{ $t('nav.vets') }}
    </UiButton>
    <UiButton
      to="/org/new"
      tone="line"
      icon="plus"
    >
      {{ $t('directory.register') }}
    </UiButton>
  </UiPageHead>
  <UiTabs
    v-model="kind"
    :tabs="tabs"
    :label="$t('directory.title')"
  />
  <UiFilters
    :filters="filters"
    :active="active"
    :sorts="['rating', 'newest', 'nearest']"
    :placeholder="$t('directory.search')"
    @clear="clear"
  />
  <DirectoryBrowser
    v-slot="{ row }"
    :list="list"
    :pins="pins"
    :title="$t('directory.none')"
  >
    <PlaceOrganizationTile :row="row" />
  </DirectoryBrowser>
</template>
