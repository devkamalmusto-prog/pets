<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const TABS = [['suggested', 'users'], ['find', 'search'], ['following', 'heart'], ['followers', 'user-check']] as const
const tab = useTab(() => TABS.map(([key]) => key), 'list')
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`people.${key}`) })))
const { filters, query, clear } = useFilters(['q'])
// Whoever starts typing is looking for someone in particular.
watch(() => filters.q, now => now && tab.value === 'suggested' && (tab.value = 'find'))
const ready = computed(() => tab.value !== 'find' || filters.q.length > 1)
const list = useList(() => communityApi.people, { client: true, when: () => ready.value, query: () => ({ ...query(), list: tab.value, per_page: 18 }) })
usePageSeo(() => ({ title: t('people.title'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('people.title')"
    :sub="$t('people.sub')"
    icon="users"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('people.title')"
    />
    <UiFilters
      :filters="filters"
      :active="0"
      :placeholder="$t('people.search')"
      @clear="clear"
    />
    <UiEmpty
      v-if="!ready"
      icon="search"
      :title="$t('people.start')"
      :body="$t('people.start_body')"
    />
    <UiAsync
      v-else
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="users"
      :title="$t(`people.none_${tab}`)"
      @retry="list.refresh"
    >
      <ul class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
        <li
          v-for="row in list.items.value"
          :key="row.id"
          class="flex flex-col gap-3 rounded-tile bg-page p-3.5"
        >
          <SocialPersonLine
            :name="row.name"
            :to="`/people/${row.slug}`"
            :avatar="row.avatar"
            :sub="[row.governorate, row.followers_count ? $t('profile.followers', { n: row.followers_count }, row.followers_count) : null].filter(Boolean).join(' · ')"
          />
          <span class="flex gap-2 *:flex-1">
            <SocialFollowButton
              :id="row.id"
              type="user"
              :name="row.name"
            />
            <SocialMessageButton
              v-if="row.takes_messages"
              tone="line"
              :person-id="row.id"
              :name="row.name"
            />
          </span>
        </li>
      </ul>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
