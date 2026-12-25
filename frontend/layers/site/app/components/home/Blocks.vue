<script setup lang="ts">
import type { SiteBlock } from '#layers/core/shared/types/content'

/** Sections written in the admin area. Every second one puts its picture on the other side. */
defineProps<{ blocks: SiteBlock[] }>()
</script>

<template>
  <section
    v-for="(block, at) in blocks"
    :key="block.id"
    class="grid items-center gap-6 overflow-hidden rounded-panel bg-card line-inset"
    :class="{ 'md:grid-cols-2': block.picture }"
  >
    <div class="flex flex-col items-start gap-4 p-5 md:p-10">
      <UiWell
        v-if="block.icon"
        :icon="block.icon"
        :size="72"
      />
      <h2 class="text-3xl md:text-4xl">
        {{ block.title }}
      </h2>
      <p
        v-if="block.body"
        class="whitespace-pre-line text-lg text-mute"
      >
        {{ block.body }}
      </p>
      <UiButton
        v-if="block.button && block.link"
        size="lg"
        :to="block.link"
      >
        {{ block.button }}
      </UiButton>
    </div>
    <img
      v-if="block.picture"
      :src="block.picture.url"
      alt=""
      :width="block.picture.width ?? undefined"
      :height="block.picture.height ?? undefined"
      loading="lazy"
      class="size-full max-h-110"
      :class="{ 'md:order-first': at % 2 }"
    >
  </section>
</template>
