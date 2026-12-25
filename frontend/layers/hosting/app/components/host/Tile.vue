<script setup lang="ts">
import type { Host } from '#layers/core/shared/types/hosting'

/** A home that takes pets in. */
const props = defineProps<{ host: Host }>()
const { area, distance, syp } = useFormat()
const cover = computed(() => props.host.photos[0])
const offers = computed(() => COMFORTS.filter(([key]) => props.host.comforts.includes(key)).slice(0, 3))
</script>

<template>
  <article class="flex flex-col gap-3 rounded-tile bg-card p-3.5 line-inset md:rounded-panel">
    <img
      v-if="cover"
      :src="cover.thumb_url ?? cover.url"
      alt=""
      width="480"
      height="200"
      loading="lazy"
      decoding="async"
      class="h-36 w-full rounded-[18px]"
    >
    <div class="flex items-center gap-3.5">
      <UiAvatar
        :media="host.person.avatar"
        :name="host.person.name"
        :size="64"
        ring="mint"
      />
      <div class="min-w-0">
        <h3 class="truncate text-xl">
          <UiLink
            :to="`/hosts/${host.person.slug}`"
            class="hover:underline"
          >
            {{ host.person.name }}
          </UiLink>
        </h3>
        <p class="truncate text-[0.9375rem] text-mute">
          {{ area(host.address) }}
        </p>
      </div>
    </div>
    <div class="flex flex-wrap gap-1.5">
      <RatingStars :rating="host.rating" />
      <UiTag
        v-if="host.distance_km !== null"
        icon="navigation"
      >
        {{ distance(host.distance_km) }}
      </UiTag>
      <UiTag
        v-for="([key, icon]) in offers"
        :key="key"
        :icon="icon"
      >
        {{ $t(`mark.${key}`) }}
      </UiTag>
    </div>
    <p class="mt-auto flex items-center justify-between gap-3">
      <b class="text-lg tabular-nums">{{ host.price_per_day === null ? $t('host.free') : $t('host.per_day', { price: syp(host.price_per_day) }) }}</b>
      <UiButton
        :to="`/hosts/${host.person.slug}`"
        tone="soft"
        size="sm"
        icon="house-heart"
      >
        {{ $t('common.open') }}
      </UiButton>
    </p>
  </article>
</template>
