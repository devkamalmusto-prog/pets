<script setup lang="ts">
import type { ManagedOrganization } from '#layers/core/shared/types/directory'

defineProps<{ organization: ManagedOrganization }>()
const writing = ref(false)
const posts = useTemplateRef('posts')
</script>

<template>
  <UiEmpty
    v-if="organization.status !== 'approved'"
    icon="clock"
    :title="$t('org.posts_later')"
  />
  <template v-else>
    <div class="flex justify-end">
      <UiButton
        icon="plus"
        @click="writing = true"
      >
        {{ $t('social.new_post') }}
      </UiButton>
    </div>
    <SocialPostList
      ref="posts"
      client
      :query="{ organization: organization.slug }"
    />
    <SocialPostComposer
      v-if="writing"
      v-model="writing"
      :organization-id="organization.id"
      @saved="posts?.refresh()"
    />
  </template>
</template>
