<script setup lang="ts">
import type { SearchType } from '#layers/core/shared/types/directory'

const TYPES: Record<SearchType, string> = { pet: 'paw-print', vet: 'stethoscope', organization: 'hospital', post: 'message-circle-heart', group: 'users', occasion: 'party-popper', host: 'house-heart' }
/** What each kind of result can be narrowed by. */
const MARKS: Partial<Record<SearchType, [string, string][]>> = {
  pet: [['for_adoption', 'house-heart'], ['lost', 'siren'], ['seeks_mate', 'heart'], ['male', 'mars'], ['female', 'venus'], ['neutered', 'shield-check']],
  vet: [['bookable', 'calendar-check']],
  organization: [['bookable', 'calendar-check'], ['emergency', 'ambulance'], ...Object.entries(ORGANIZATION_KINDS)],
  post: [['photos', 'camera']],
  occasion: Object.entries(OCCASION_KINDS),
  host: [['free', 'hand-heart'], ...COMFORTS.map(([key, icon]) => [key, icon] as [string, string])],
}
const RATED: SearchType[] = ['vet', 'organization', 'host']

const { t } = useI18n()
const { distance, number } = useFormat()
const { filters, query, active, clear } = useFilters(['q', 'governorate_id', 'city_id', 'species_id', 'breed_id', 'mark', 'rating', 'sort', 'verified', 'lat', 'lng', 'km'])
const type = useTab<'all' | SearchType>(() => ['all', ...Object.keys(TYPES) as SearchType[]], 'type')
const only = computed(() => type.value === 'all' ? null : type.value)
// A mark of pets says nothing about doctors.
watch(type, () => Object.assign(filters, { mark: '', ...(only.value && RATED.includes(only.value) ? {} : { rating: '' }) }))

const marks = computed(() => (only.value && MARKS[only.value] ? MARKS[only.value]! : []).map(([value, icon]) => ({ value, icon, label: t(`mark.${value}`) })))
const sorts = computed(() => ['newest', 'nearest', ...(!only.value || RATED.includes(only.value) ? ['rating'] : [])])
const started = computed(() => active.value > 0 || !!only.value)
const list = useList(() => openApi.search, {
  client: true,
  when: () => started.value,
  query: () => {
    const { mark, ...rest } = query()
    return { ...rest, 'type': only.value ?? '', 'marks[0]': mark }
  },
})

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
    :marks="marks"
    :sorts="sorts"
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
              v-if="hit.rating"
              tone="amber"
              icon="star"
            >
              {{ number(hit.rating) }}
            </UiTag>
            <UiTag
              v-if="hit.marks.includes('bookable')"
              tone="mint"
              icon="calendar-check"
            >
              {{ $t('mark.bookable') }}
            </UiTag>
            <UiTag
              v-if="hit.marks.includes('lost')"
              tone="red"
              icon="siren"
            >
              {{ $t('mark.lost') }}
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
