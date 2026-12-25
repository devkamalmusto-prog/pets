<script setup lang="ts">
const { t } = useI18n()
const { filters, query, active, clear } = useFilters(['q', 'species_id', 'governorate_id'])
const list = useList(() => openApi.groups, { query })
usePageSeo(() => ({ title: t('groups.title'), description: t('groups.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('groups.title')"
    icon="users-round"
  >
    <UiButton
      to="/community"
      tone="soft"
      icon="message-circle-heart"
    >
      {{ $t('feed.title') }}
    </UiButton>
    <UiButton
      to="/app/groups/new"
      icon="plus"
    >
      {{ $t('groups.create') }}
    </UiButton>
  </UiPageHead>
  <UiFilters
    :filters="filters"
    :active="active"
    @clear="clear"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="users-round"
    :title="$t('groups.none')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <article
        v-for="group in list.items.value"
        :key="group.id"
        class="flex flex-col gap-3 rounded-tile bg-card p-4 line-inset md:rounded-panel"
      >
        <div class="flex items-center gap-3.5">
          <UiAvatar
            v-if="group.cover"
            :media="group.cover"
            :size="72"
          />
          <UiWell
            v-else
            :icon="group.species?.icon ?? 'users-round'"
            :size="72"
          />
          <div class="min-w-0">
            <h2 class="truncate text-xl">
              <UiLink
                :to="`/community/groups/${group.slug}`"
                class="hover:underline"
              >
                {{ group.name }}
              </UiLink>
            </h2>
            <p class="text-sm text-mute">
              {{ [$t('groups.members', { n: group.members_count }, group.members_count), group.governorate].filter(Boolean).join(' · ') }}
            </p>
          </div>
        </div>
        <p
          v-if="group.about"
          class="line-clamp-2 text-mute"
        >
          {{ group.about }}
        </p>
        <UiButton
          :to="`/community/groups/${group.slug}`"
          tone="soft"
          size="sm"
          class="mt-auto"
        >
          {{ $t('common.open') }}
        </UiButton>
      </article>
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
