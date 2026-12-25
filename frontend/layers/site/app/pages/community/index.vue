<script setup lang="ts">
const { t } = useI18n()
const { me } = useSession()

const TABS = [['for_you', 'paw-print'], ['latest', 'clock'], ['top', 'trending-up'], ['following', 'heart'], ['saved', 'bookmark']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`feed.${key}`) })))
const { filters, query, active, clear } = useFilters(['q', 'species_id', 'governorate_id', 'photos', 'period', 'tag'])
const tags = useQuery(() => openApi.tags)

/** The first three tabs are orders of the same feed. The last two are the reader's own. */
const own = computed(() => tab.value === 'following' || tab.value === 'saved')
const asked = computed(() => ({
  ...query(),
  ...(own.value ? { [tab.value]: true, sort: 'latest' } : { sort: tab.value }),
  period: tab.value === 'top' ? filters.period || 'month' : filters.period,
}))

usePageSeo(() => ({ title: filters.tag ? `#${filters.tag}` : t('feed.title'), description: t('feed.description'), hidden: own.value }))
</script>

<template>
  <UiPageHead
    :title="$t('feed.title')"
    icon="users"
  >
    <UiButton
      to="/app/people"
      tone="soft"
      icon="user-plus"
    >
      {{ $t('feed.people') }}
    </UiButton>
    <UiButton
      to="/community/groups"
      tone="soft"
      icon="users-round"
    >
      {{ $t('feed.groups') }}
    </UiButton>
    <UiButton
      to="/app/posts/new"
      icon="plus"
    >
      {{ $t('social.new_post') }}
    </UiButton>
  </UiPageHead>
  <UiTabs
    v-model="tab"
    :tabs="tabs"
    :label="$t('feed.title')"
  />
  <UiFilters
    :filters="filters"
    :active="active"
    :placeholder="$t('feed.search')"
    @clear="clear"
  />
  <nav
    v-if="tags.data.value?.length"
    class="no-bar -mx-4 flex gap-2 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0"
    :aria-label="$t('feed.tags')"
  >
    <button
      v-for="row in tags.data.value"
      :key="row.tag"
      type="button"
      class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-4 font-bold line-inset"
      :class="filters.tag === row.tag ? 'bg-brand text-white' : 'bg-card hover:bg-well'"
      :aria-pressed="filters.tag === row.tag"
      @click="filters.tag = filters.tag === row.tag ? '' : row.tag"
    >
      <UiIcon
        name="hash"
        :size="18"
      />{{ row.tag.replaceAll('_', ' ') }}
      <span class="tabular-nums opacity-70">{{ row.posts }}</span>
    </button>
  </nav>
  <UiEmpty
    v-if="own && !me"
    icon="heart"
    :title="$t('feed.sign_in')"
  >
    <UiButton
      :to="`/login?next=/community?tab=${tab}`"
      icon="log-in"
    >
      {{ $t('nav.login') }}
    </UiButton>
  </UiEmpty>
  <SocialPostList
    v-else
    :key="tab"
    :client="own"
    :query="asked"
    :title="own ? $t(`feed.no_${tab}`) : active ? $t('search.none') : undefined"
    :body="own ? $t(`feed.no_${tab}_body`) : undefined"
  />
</template>
