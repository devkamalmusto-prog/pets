<script setup lang="ts">
import type { Post } from '#layers/core/shared/types/community'

const props = defineProps<{ post: Post, alone?: boolean }>()
const emit = defineEmits<{ changed: [] }>()

const { ago } = useFormat()
const { t } = useI18n()
const api = useApi()
const act = useAct()
const share = useShare()
const signedIn = useSignedIn()
const { say, explain } = useToast()
const { public: { siteUrl } } = useRuntimeConfig()

/** The answer to a tap shows at once and is corrected if the server disagrees. */
const reacted = ref(props.post.reacted)
const reactions = ref(props.post.reactions_count)
const saved = ref(props.post.saved)
watch(() => props.post, (post) => {
  saved.value = post.saved
  reacted.value = post.reacted
  reactions.value = post.reactions_count
})
function flip() {
  reacted.value = !reacted.value
  reactions.value += reacted.value ? 1 : -1
}
const react = () => signedIn(async () => {
  flip()
  await api.send('post', communityApi.react(props.post.id)).catch((error) => {
    flip()
    explain(error)
  })
})

const save = () => signedIn(async () => {
  saved.value = !saved.value
  await api.send('post', communityApi.save(props.post.id))
    .then(({ data }) => say(t(data.saved ? 'social.saved' : 'social.unsaved'), data.saved ? { link: { to: '/community?tab=saved', label: t('social.see_saved') } } : {}))
    .catch((error) => {
      saved.value = !saved.value
      explain(error)
    })
})
/** The post leaves the feed at once, and comes back with one tap. */
const hidden = ref(false)
const hide = () => signedIn(async () => {
  const back = () => api.send('delete', communityApi.hide(props.post.id)).then(() => hidden.value = false).catch(explain)
  await api.send('post', communityApi.hide(props.post.id)).then(() => {
    hidden.value = true
    say(t('social.hidden'), { undo: back })
  }).catch(explain)
})

const author = computed(() => props.post.organization
  ? { name: props.post.organization.name, to: `/directory/${props.post.organization.slug}`, avatar: props.post.organization.logo, icon: 'building-2' }
  : { name: props.post.author.name, to: `/people/${props.post.author.slug}`, avatar: props.post.author.avatar, icon: 'user' })

async function remove() {
  const restore = async () => {
    await api.send('post', communityApi.restore(props.post.id)).catch(explain)
    emit('changed')
  }
  const done = await act({
    method: 'delete',
    to: communityApi.post(props.post.id),
    ask: { title: t('social.delete_ask'), body: t('social.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
    undo: restore,
  })
  if (done) emit('changed')
}
</script>

<template>
  <article
    v-show="!hidden"
    class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset md:rounded-panel md:p-5"
  >
    <SocialPersonLine
      v-bind="author"
      :sub="[ago(post.created_at), post.group?.name].filter(Boolean).join(' · ')"
    >
      <span
        v-if="post.mine"
        class="ms-auto flex"
      >
        <UiButton
          tone="ghost"
          size="sm"
          icon="pencil"
          :label="$t('common.edit')"
          :to="`/app/posts/${post.id}`"
        />
        <UiButton
          tone="ghost"
          size="sm"
          icon="trash-2"
          class="text-red"
          :label="$t('common.delete')"
          @click="remove"
        />
      </span>
      <span
        v-else
        class="ms-auto flex"
      >
        <UiButton
          v-if="!alone"
          tone="ghost"
          size="sm"
          icon="eye-off"
          :label="$t('social.hide')"
          @click="hide"
        />
        <UiButton
          tone="ghost"
          size="sm"
          icon="flag"
          :label="$t('social.report')"
          :to="`/app/report/post/${post.id}`"
        />
      </span>
    </SocialPersonLine>
    <p
      dir="auto"
      class="whitespace-pre-line break-words text-[1.0625rem]"
      :class="{ 'line-clamp-5': !alone }"
    >
      {{ post.body }}
    </p>
    <div
      v-if="post.photos.length"
      class="grid gap-1.5 overflow-hidden rounded-[18px]"
      :class="{ 'grid-cols-2': post.photos.length > 1, 'max-h-96 min-h-56 grow basis-56 auto-rows-fr': !alone }"
    >
      <a
        v-for="photo in post.photos"
        :key="photo.id"
        :href="photo.url"
        target="_blank"
        rel="noopener"
        class="min-h-0"
      ><img
        :src="alone ? photo.url : photo.thumb_url ?? photo.url"
        :alt="$t('social.photo_of', { name: author.name })"
        :width="photo.width ?? 600"
        :height="photo.height ?? 600"
        loading="lazy"
        decoding="async"
        class="w-full object-cover"
        :class="!alone ? 'h-full' : post.photos.length > 1 ? 'h-72' : 'h-auto max-h-[70vh]'"
      ></a>
    </div>
    <div
      v-if="post.pets.length"
      class="flex flex-wrap gap-2"
    >
      <UiLink
        v-for="pet in post.pets"
        :key="pet.id"
        :to="`/pets/${pet.slug}`"
        class="flex items-center gap-2 rounded-full bg-page p-1 pe-4 font-bold hover:bg-well"
      >
        <UiAvatar
          :media="pet.photo"
          :icon="pet.species.icon"
          :size="36"
        />
        {{ pet.name }}
      </UiLink>
    </div>
    <div
      v-if="post.tags.length"
      class="flex flex-wrap gap-1.5"
    >
      <UiLink
        v-for="tag in post.tags"
        :key="tag"
        :to="`/community?tab=latest&tag=${encodeURIComponent(tag)}`"
        class="flex min-h-9 items-center gap-1 rounded-full bg-well px-3 text-sm font-bold text-brand hover:bg-well-2"
      >
        <UiIcon
          name="hash"
          :size="16"
        />{{ tag.replaceAll('_', ' ') }}
      </UiLink>
    </div>
    <footer class="mt-auto flex items-center gap-1.5">
      <UiButton
        tone="ghost"
        size="sm"
        icon="paw-print"
        :class="reacted ? 'bg-well [&_svg]:fill-well-2' : ''"
        :aria-pressed="reacted"
        :aria-label="$t('social.like')"
        @click="react"
      >
        <span class="tabular-nums">{{ reactions }}</span>
      </UiButton>
      <UiButton
        tone="ghost"
        size="sm"
        icon="message-circle"
        :to="`/community/${post.id}`"
        :aria-label="$t('social.comments')"
      >
        <span class="tabular-nums">{{ post.comments_count }}</span>
      </UiButton>
      <UiButton
        tone="ghost"
        size="sm"
        icon="bookmark"
        class="ms-auto"
        :class="saved ? 'bg-well [&_svg]:fill-well-2' : ''"
        :aria-pressed="saved"
        :label="$t(saved ? 'social.unsave' : 'social.save')"
        @click="save"
      />
      <UiButton
        tone="ghost"
        size="sm"
        icon="share-2"
        :label="$t('common.share')"
        @click="share(author.name, `${siteUrl}/community/${post.id}`)"
      />
    </footer>
  </article>
</template>
