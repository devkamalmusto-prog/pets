<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'

/** Top of any public profile: picture, name, state and the ways to reach it. */
defineProps<{ name: string, sub?: string, media?: Media | null, cover?: Media | null, icon: string }>()
</script>

<template>
  <section class="overflow-hidden rounded-panel bg-card line-inset">
    <img
      v-if="cover"
      :src="cover.url"
      alt=""
      :width="cover.width ?? 1400"
      :height="cover.height ?? 400"
      class="h-36 w-full md:h-52"
    >
    <div class="flex flex-col gap-4 p-4 md:flex-row md:items-center md:p-6">
      <div class="flex min-w-0 flex-1 items-center gap-4">
        <UiAvatar
          v-if="media"
          :media="media"
          :name="name"
          :size="96"
          ring="mint"
        />
        <UiWell
          v-else
          :icon="icon"
          :size="96"
        />
        <div class="flex min-w-0 flex-col gap-2">
          <h1 class="text-2xl md:text-3xl">
            {{ name }}
          </h1>
          <p
            v-if="sub"
            class="text-mute"
          >
            {{ sub }}
          </p>
          <div class="flex flex-wrap gap-1.5">
            <slot name="tags" />
          </div>
        </div>
      </div>
      <div class="flex flex-wrap gap-2">
        <slot />
      </div>
    </div>
  </section>
</template>
