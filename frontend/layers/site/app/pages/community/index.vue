<script setup lang="ts">
const { t } = useI18n()
const { me } = useSession()
const signedIn = useSignedIn()
const writing = ref(false)
const posts = useTemplateRef('posts')

const TABS = [['everyone', 'globe'], ['following', 'heart']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`feed.${key}`) })))
const { filters, query, active, clear } = useFilters(['species_id', 'governorate_id'])

usePageSeo(() => ({ title: t('feed.title'), description: t('feed.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('feed.title')"
    icon="users"
  >
    <UiButton
      to="/community/groups"
      tone="soft"
      icon="users-round"
    >
      {{ $t('feed.groups') }}
    </UiButton>
    <UiButton
      icon="plus"
      @click="signedIn(() => writing = true)"
    >
      {{ $t('social.new_post') }}
    </UiButton>
  </UiPageHead>
  <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('feed.title')"
    />
    <UiFilters
      :filters="filters"
      :active="active"
      class="md:w-1/2"
      @clear="clear"
    />
  </div>
  <UiEmpty
    v-if="tab === 'following' && !me"
    icon="heart"
    :title="$t('feed.sign_in')"
  >
    <UiButton
      to="/login?next=/community?tab=following"
      icon="log-in"
    >
      {{ $t('nav.login') }}
    </UiButton>
  </UiEmpty>
  <SocialPostList
    v-else
    ref="posts"
    :key="tab"
    :client="tab === 'following'"
    :query="{ ...query(), following: tab === 'following' }"
    :title="tab === 'following' ? $t('feed.no_following') : undefined"
    :body="tab === 'following' ? $t('feed.no_following_body') : undefined"
  />
  <SocialPostComposer
    v-if="writing"
    v-model="writing"
    @saved="posts?.refresh()"
  />
</template>
