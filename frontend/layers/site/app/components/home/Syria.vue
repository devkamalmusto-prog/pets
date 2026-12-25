<script setup lang="ts">
import type { Option } from '#layers/core/shared/types/api'

/** The governorates placed by their real positions, drawn without loading a map. */
const { data } = useQuery(() => endpoint<Option[]>('public/options/governorates'), { same: true })
const BOX = { west: 35.4, east: 42.3, south: 32.3, north: 37.4 }
const places = computed(() => {
  const spots = (data.value ?? []).filter(row => row.location).map(row => ({
    ...row,
    left: ((row.location!.lng - BOX.west) / (BOX.east - BOX.west)) * 100,
    top: ((BOX.north - row.location!.lat) / (BOX.north - BOX.south)) * 100,
  }))
  // A name moves above its pin when a neighbour sits right below it.
  return spots.map(spot => ({ ...spot, raised: spots.some(other => other !== spot && Math.abs(other.left - spot.left) < 6 && other.top - spot.top >= 0 && other.top - spot.top < 9) }))
})
</script>

<template>
  <section class="grid gap-5 rounded-panel bg-card p-5 line-inset md:grid-cols-[1fr_1.2fr] md:p-10">
    <div class="flex flex-col gap-4">
      <h2 class="text-3xl md:text-4xl">
        {{ $t('home.syria.title') }}
      </h2>
      <p class="text-lg text-mute">
        {{ $t('home.syria.body') }}
      </p>
      <div class="grid grid-cols-2 gap-2 md:grid-cols-3">
        <UiLink
          v-for="place in places"
          :key="place.value"
          :to="`/directory?governorate_id=${place.value}`"
          class="flex min-h-13 items-center rounded-2xl bg-page px-4 font-bold text-brand hover:bg-well"
        >
          {{ place.label }}
        </UiLink>
      </div>
    </div>
    <div
      dir="ltr"
      aria-hidden="true"
      class="relative hidden aspect-[1.25] rounded-tile bg-page md:block"
    >
      <span
        v-for="place in places"
        :key="place.value"
        class="absolute flex -translate-x-1/2 -translate-y-1/2 items-center"
        :class="place.raised ? 'flex-col-reverse' : 'flex-col'"
        :style="{ left: `${place.left}%`, top: `${place.top}%` }"
      ><UiIcon
         name="map-pin"
         :size="34"
         class="fill-well text-brand"
       />
        <b class="whitespace-nowrap text-xs">{{ place.label }}</b></span>
    </div>
  </section>
</template>
