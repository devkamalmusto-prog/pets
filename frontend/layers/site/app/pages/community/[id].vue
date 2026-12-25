<script setup lang="ts">
const id = String(useRoute().params.id)
const { t } = useI18n()
const localePath = useLocalePath()
const { data: post, loading, error, refresh } = useQuery(() => openApi.post(id), { vital: true })
const { public: { siteUrl } } = useRuntimeConfig()

/** A signed-in reader sees their own reaction, which the shared page cannot know. */
const { me } = useSession()
watch(me, now => now && refresh())

usePageSeo(() => post.value && {
  title: t('feed.post_title', { name: post.value.organization?.name ?? post.value.author.name }),
  description: post.value.body,
  image: post.value.photos[0]?.url,
  type: 'article',
  within: { label: t('feed.title'), path: '/community' },
  hidden: post.value.visibility !== 'everyone',
  data: {
    '@type': 'SocialMediaPosting',
    'headline': post.value.body.slice(0, 100),
    'articleBody': post.value.body,
    'datePublished': post.value.created_at,
    'url': `${siteUrl}/community/${id}`,
    'image': post.value.photos.map(photo => photo.url),
    'author': { '@type': 'Person', 'name': post.value.author.name, 'url': `${siteUrl}/people/${post.value.author.slug}` },
    'commentCount': post.value.comments_count,
  },
})

async function changed() {
  await refresh()
  if (error.value?.status === 404) await navigateTo(localePath('/community'))
}
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <h1 class="sr-only">
      {{ $t('feed.title') }}
    </h1>
    <div
      v-if="post"
      class="grid items-start gap-4 md:grid-cols-2"
    >
      <SocialPostItem
        :post="post"
        alone
        @changed="changed"
      />
      <CommunityComments
        :post-id="post.id"
        @changed="refresh"
      />
    </div>
  </UiAsync>
</template>
