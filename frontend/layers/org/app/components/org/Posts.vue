<script setup lang="ts">
import type { ManagedOrganization } from '#layers/core/shared/types/directory'

defineProps<{ organization: ManagedOrganization }>()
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
        :to="`/app/posts/new?organization=${organization.id}`"
      >
        {{ $t('social.new_post') }}
      </UiButton>
    </div>
    <SocialPostList
      client
      :query="{ organization: organization.slug }"
    />
  </template>
</template>
