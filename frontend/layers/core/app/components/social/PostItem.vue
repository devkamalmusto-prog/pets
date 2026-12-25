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
const { explain } = useToast()
const { public: { siteUrl } } = useRuntimeConfig()

/** The answer to a tap shows at once and is corrected if the server disagrees. */
const reacted = ref(props.post.reacted)
const reactions = ref(props.post.reactions_count)
watch(() => props.post, (post) => {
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

const author = computed(() => props.post.organization
  ? { name: props.post.organization.name, to: `/directory/${props.post.organization.slug}`, avatar: props.post.organization.logo, icon: 'building-2' }
  : { name: props.post.author.name, to: `/people/${props.post.author.slug}`, avatar: props.post.author.avatar, icon: 'user' })

const editing = ref(false)
const reporting = ref(false)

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
  <article class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset md:rounded-panel md:p-5">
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
          @click="editing = true"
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
      <UiButton
        v-else
        tone="ghost"
        size="sm"
        icon="flag"
        class="ms-auto"
        :label="$t('social.report')"
        @click="signedIn(() => reporting = true)"
      />
    </SocialPersonLine>
    <p
      dir="auto"
      class="whitespace-pre-line break-words text-[17px]"
      :class="{ 'line-clamp-5': !alone }"
    >
      {{ post.body }}
    </p>
    <div
      v-if="post.photos.length"
      class="grid gap-1.5 overflow-hidden rounded-[18px]"
      :class="{ 'grid-cols-2': post.photos.length > 1 }"
    >
      <a
        v-for="photo in post.photos"
        :key="photo.id"
        :href="photo.url"
        target="_blank"
        rel="noopener"
      ><img
        :src="alone ? photo.url : photo.thumb_url ?? photo.url"
        :alt="$t('social.photo_of', { name: author.name })"
        :width="photo.width ?? 600"
        :height="photo.height ?? 600"
        loading="lazy"
        decoding="async"
        class="max-h-96 w-full"
        :class="post.photos.length > 1 ? 'h-48' : 'h-auto'"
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
        icon="share-2"
        class="ms-auto"
        :label="$t('common.share')"
        @click="share(author.name, `${siteUrl}/community/${post.id}`)"
      />
    </footer>
    <SocialPostComposer
      v-if="editing"
      v-model="editing"
      :post="post"
      @saved="$emit('changed')"
    />
    <SocialReportDialog
      v-if="reporting"
      v-model="reporting"
      type="post"
      :target="post.id"
    />
  </article>
</template>
