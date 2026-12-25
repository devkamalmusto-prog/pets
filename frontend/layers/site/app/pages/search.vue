<script setup lang="ts">
import type { SearchType } from '#layers/core/shared/types/directory'

const TYPES: Record<SearchType, string> = { pet: 'paw-print', vet: 'stethoscope', organization: 'hospital', post: 'message-circle-heart', group: 'users' }

const { t } = useI18n()
const { distance } = useFormat()
const { filters, query, active, clear } = useFilters(['q', 'governorate_id', 'city_id', 'species_id', 'verified', 'lat', 'lng', 'km'])
const type = useTab<'all' | SearchType>(() => ['all', 'pet', 'vet', 'organization', 'post', 'group'], 'type')

const started = computed(() => active.value > 0)
const list = useList(() => openApi.search, { client: true, when: () => started.value, query: () => ({ ...query(), type: type.value === 'all' ? '' : type.value }) })

/** The counts come with the first page only, so they are kept while paging. */
const counts = shallowRef<Partial<Record<SearchType, number>>>({})
watch(() => list.meta.value.counts, now => now && (counts.value = now as typeof counts.value), { immediate: true })

const tabs = computed(() => [
  { key: 'all' as const, label: t('common.all'), icon: 'search' },
  ...(Object.keys(TYPES) as SearchType[]).map(key => ({ key, label: t(`search.${key}`), icon: TYPES[key], count: counts.value[key] })),
])

usePageSeo(() => ({ title: filters.q ? t('search.title_for', { q: filters.q }) : t('nav.search'), hidden: true }))
</script>

<template>
  <h1 class="sr-only">
    {{ $t('nav.search') }}
  </h1>
  <UiFilters
    :filters="filters"
    :active="active"
    :placeholder="$t('home.search')"
    @clear="clear"
  />
  <UiPanel>
    <UiTabs
      v-model="type"
      :tabs="tabs"
      :label="$t('nav.search')"
    />
    <UiEmpty
      v-if="!started"
      icon="search"
      :title="$t('search.start')"
      :body="$t('search.start_body')"
    />
    <UiAsync
      v-else
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="search"
      :title="$t('search.none')"
      :body="$t('search.none_body')"
      :rows="6"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="hit in list.items.value"
          :key="hit.id"
          :title="hit.title"
          :sub="hit.subtitle"
          :to="hit.link"
        >
          <template #lead>
            <UiAvatar
              :media="hit.image"
              :icon="hit.icon"
              :size="56"
            />
          </template>
          <template #state>
            <UiTag :icon="TYPES[hit.type]">
              {{ $t(`search.one.${hit.type}`) }}
            </UiTag>
            <UiTag
              v-if="hit.verified"
              tone="mint"
              icon="badge-check"
            >
              {{ $t('directory.verified') }}
            </UiTag>
            <UiTag
              v-if="hit.distance_km !== null"
              icon="navigation"
            >
              {{ distance(hit.distance_km) }}
            </UiTag>
          </template>
        </UiRow>
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
