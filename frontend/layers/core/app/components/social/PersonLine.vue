<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'

defineProps<{ name: string, to: string, avatar?: Media | null, sub?: string, icon?: string }>()
</script>

<template>
  <div class="flex min-w-0 items-center gap-3">
    <UiAvatar
      :media="avatar"
      :name="name"
      :icon="icon"
      :size="50"
    />
    <div class="min-w-0">
      <UiLink
        :to="to"
        class="block truncate font-bold leading-snug hover:underline"
      >
        {{ name }}
      </UiLink>
      <p
        v-if="sub"
        class="truncate text-sm text-mute"
      >
        {{ sub }}
      </p>
    </div>
    <slot />
  </div>
</template>
