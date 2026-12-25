<script setup lang="ts">
import type { Occasion } from '#layers/core/shared/types/occasions'

/** One occasion in a grid, its date first. */
defineProps<{ occasion: Occasion, to: string }>()
const { area, clock, parts } = useFormat()
</script>

<template>
  <article
    class="relative flex flex-col gap-3 rounded-tile bg-card p-3 line-inset md:rounded-panel md:p-3.5"
    :class="{ 'opacity-70': occasion.cancelled }"
  >
    <div class="relative h-44 overflow-hidden rounded-[18px] bg-brand">
      <img
        v-if="occasion.photo ?? occasion.host.photo"
        :src="(occasion.photo ?? occasion.host.photo)!.url"
        :alt="occasion.title"
        loading="lazy"
        class="size-full"
      >
      <UiIcon
        v-else
        :name="occasion.icon"
        :size="90"
        class="absolute inset-0 m-auto text-white"
      />
      <time
        :datetime="occasion.starts_at"
        class="absolute start-3 top-3 flex min-w-16 flex-col items-center rounded-2xl bg-white px-3 py-2 text-brand"
      >
        <b class="text-3xl leading-none tabular-nums">{{ parts(occasion.starts_at).day }}</b>
        <small class="text-sm font-bold">{{ parts(occasion.starts_at).month }}</small>
      </time>
      <UiTag
        class="absolute bottom-3 start-3"
        :tone="occasion.cancelled ? 'red' : 'solid'"
        :icon="occasion.cancelled ? 'ban' : occasion.icon"
      >
        {{ $t(occasion.cancelled ? 'occasion.cancelled' : `occasion.kind.${occasion.kind}`) }}
      </UiTag>
    </div>
    <h3 class="text-xl leading-snug">
      <UiLink
        :to="to"
        class="after:absolute after:inset-0 hover:underline"
      >
        {{ occasion.title }}
      </UiLink>
    </h3>
    <ul class="flex flex-col gap-1 text-[0.9375rem] text-mute">
      <li class="flex items-center gap-2">
        <UiIcon
          name="clock"
          :size="20"
        />{{ clock(occasion.starts_at) }}
      </li>
      <li
        v-if="area(occasion.address)"
        class="flex items-center gap-2"
      >
        <UiIcon
          name="map-pin"
          :size="20"
        />{{ area(occasion.address) }}
      </li>
      <li class="flex items-center gap-2">
        <UiIcon
          name="paw-print"
          :size="20"
        />{{ $t('occasion.host_line', { name: occasion.host.name }) }}{{ occasion.guests_count ? ` · ${$t('occasion.guests_n', { n: occasion.guests_count }, occasion.guests_count)}` : '' }}
      </li>
    </ul>
  </article>
</template>
