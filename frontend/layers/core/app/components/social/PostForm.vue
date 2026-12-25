<script setup lang="ts">
import type { Post } from '#layers/core/shared/types/community'

/** Writes or edits a post. The caller fixes the group or the organization it belongs to. */
const props = defineProps<{ post?: Post | null, groupId?: string, organizationId?: string }>()
const emit = defineEmits<{ saved: [post: Post] }>()
const { t } = useI18n()
const limits = useSetup().of('community')

const initial = () => ({
  body: props.post?.body ?? '',
  visibility: props.post?.visibility ?? 'everyone',
  pet_ids: props.post?.pets.map(pet => pet.id) ?? [] as string[],
  attachments: props.post?.photos.map(photo => photo.id) ?? [] as string[],
})
const form = useForm({
  to: () => props.post ? communityApi.post(props.post.id) : communityApi.posts,
  method: props.post ? 'put' : 'post',
  initial,
  required: ['body'],
  shape: values => props.post ? values : { ...values, group_id: props.groupId, organization_id: props.organizationId },
})

const { can } = useSession()
const { data: pets } = useQuery(() => ownerApi.pets, { client: true, when: () => can('pets.manage'), query: () => ({ per_page: 50 }) })
const petOptions = computed(() => (pets.value ?? []).map(pet => ({ value: pet.id, label: pet.name, icon: pet.species.icon })))
const audiences = computed(() => [
  { value: 'everyone', label: t('social.everyone'), icon: 'globe' },
  { value: 'followers', label: t('social.followers'), icon: 'users' },
])

async function save() {
  const answer = await form.submit({ title: t(props.post ? 'social.edit_ask' : 'social.publish_ask'), yes: t(props.post ? 'common.yes_save' : 'social.publish_yes'), icon: 'message-circle-heart' })
  if (answer) emit('saved', answer.data)
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiArea
      name="body"
      :rows="4"
      :length="2000"
      :label="$t('social.body')"
      :placeholder="$t('social.body_hint')"
    />
    <UiFiles
      name="attachments"
      collection="post"
      :current="post?.photos"
      :max="limits.photos_per_post"
      :label="$t('social.photos')"
    />
    <div class="grid gap-x-4 md:grid-cols-2">
      <UiSelect
        v-if="petOptions.length"
        name="pet_ids"
        multiple
        icon="paw-print"
        :options="petOptions"
        :label="$t('social.pets')"
      />
      <UiChoice
        name="visibility"
        small
        :columns="2"
        :choices="audiences"
        :label="$t('social.audience')"
      />
    </div>
    <UiActions
      icon="send"
      :ready="form.ready.value"
      :label="$t(post ? 'common.save' : 'social.publish')"
    />
  </UiForm>
</template>
