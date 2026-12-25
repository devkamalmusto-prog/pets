<script setup lang="ts">
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { me } = useSession()
const act = useAct()
const signedIn = useSignedIn()
const { data: group, loading, error, refresh } = useQuery(() => openApi.group(slug), { vital: true })
watch(me, now => now && refresh())
const writing = ref(false)
const posts = useTemplateRef('posts')

const join = () => signedIn(async () => {
  if (!group.value) return
  const leaving = group.value.joined
  const done = await act({
    method: 'post',
    to: communityApi.join(group.value.id),
    ask: { title: t(leaving ? 'groups.leave_ask' : 'groups.join_ask', { name: group.value.name }), yes: t(leaving ? 'groups.leave_yes' : 'groups.join_yes'), icon: 'users-round', tone: leaving ? 'red' : 'mint' },
  })
  if (done) await refresh()
})
usePageSeo(() => group.value && { title: group.value.name, description: group.value.about ?? t('groups.description'), image: group.value.cover?.url })
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <template v-if="group">
      <DirectoryHead
        :name="group.name"
        :sub="group.about ?? undefined"
        :media="group.cover"
        :icon="group.species?.icon ?? 'users-round'"
      >
        <template #tags>
          <UiTag icon="users">
            {{ $t('groups.members', { n: group.members_count }, group.members_count) }}
          </UiTag>
          <UiTag
            v-if="group.governorate"
            icon="map-pin"
          >
            {{ group.governorate }}
          </UiTag>
        </template>
        <UiButton
          v-if="group.joined"
          icon="plus"
          @click="writing = true"
        >
          {{ $t('social.new_post') }}
        </UiButton>
        <UiButton
          :tone="group.joined ? 'line' : 'brand'"
          :icon="group.joined ? 'log-out' : 'user-plus'"
          @click="join"
        >
          {{ $t(group.joined ? 'groups.leave' : 'groups.join') }}
        </UiButton>
        <SocialShareButton :title="group.name" />
      </DirectoryHead>
      <SocialPostList
        ref="posts"
        :query="{ group: group.slug }"
      />
      <SocialPostComposer
        v-if="writing"
        v-model="writing"
        :group-id="group.id"
        @saved="posts?.refresh()"
      />
    </template>
  </UiAsync>
</template>
