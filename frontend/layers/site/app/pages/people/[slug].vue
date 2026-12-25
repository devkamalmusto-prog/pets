<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { date } = useFormat()
const { data: person, loading, error, refresh } = useQuery(() => openApi.person(slug), { vital: true })
const TABS = [['pets', 'paw-print'], ['posts', 'message-circle-heart']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`profile.${key}`) })))

usePageSeo(() => person.value && {
  title: person.value.name,
  description: person.value.bio ?? t('profile.person_description', { name: person.value.name }),
  image: person.value.avatar?.url,
  type: 'profile',
})
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="person">
      <DirectoryHead
        :name="person.name"
        :sub="person.bio ?? undefined"
        :media="person.avatar"
        icon="user"
      >
        <template #tags>
          <UiTag
            v-if="person.governorate"
            icon="map-pin"
          >
            {{ person.governorate }}
          </UiTag>
          <UiTag icon="calendar-days">
            {{ $t('profile.joined', { date: date(person.joined_at) }) }}
          </UiTag>
          <UiTag
            v-if="person.followers_count"
            icon="heart"
          >
            {{ $t('profile.followers', { n: person.followers_count }, person.followers_count) }}
          </UiTag>
        </template>
        <SocialFollowButton
          type="user"
          :id="person.id"
          :name="person.name"
        />
        <SocialShareButton :title="person.name" />
      </DirectoryHead>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="person.name"
        />
        <PetPublicList
          v-if="tab === 'pets'"
          :query="{ owner: person.slug }"
        />
        <SocialPostList
          v-else
          :query="{ author: person.slug }"
        />
      </UiPanel>
    </template>
  </UiAsync>
</template>
