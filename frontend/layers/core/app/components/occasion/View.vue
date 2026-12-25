<script setup lang="ts">
import type { Occasion } from '#layers/core/shared/types/occasions'

/** The page of one occasion, the same for a visitor, a guest and the host. */
const props = defineProps<{ occasion: Occasion }>()
const { t } = useI18n()
const { day, clock, area } = useFormat()
const facts = computed(() => [
  { label: t('occasion.when'), value: `${day(props.occasion.starts_at)} · ${clock(props.occasion.starts_at)}`, icon: 'calendar-clock' },
  { label: t('occasion.where'), value: area(props.occasion.address), icon: 'map-pin' },
  { label: t('occasion.street'), value: props.occasion.address.address, icon: 'signpost' },
  { label: t('occasion.room'), value: props.occasion.max_guests ? t('occasion.room_n', { n: props.occasion.guests_count, most: props.occasion.max_guests }) : t('occasion.room_open'), icon: 'users' },
])
const pins = computed(() => props.occasion.address.location ? [{ id: props.occasion.id, label: props.occasion.title, tone: 'brand' as const, ...props.occasion.address.location }] : [])
const coming = computed(() => props.occasion.guests?.filter(guest => guest.status === 'accepted') ?? [])
/** A marriage shows both of them. */
const pair = computed(() => props.occasion.kind === 'marriage' ? [props.occasion.host, ...(props.occasion.guests?.slice(0, 1).map(guest => guest.pet) ?? [])] : [])
const picture = computed(() => props.occasion.photo ?? props.occasion.host.photo)
</script>

<template>
  <section class="relative isolate grid min-h-72 overflow-hidden rounded-panel bg-brand text-white md:grid-cols-[1.2fr_1fr]">
    <div class="flex flex-col justify-center gap-3 p-5 md:p-10">
      <UiTag
        :tone="occasion.cancelled ? 'light' : 'solid'"
        :icon="occasion.cancelled ? 'ban' : occasion.icon"
      >
        {{ $t(occasion.cancelled ? 'occasion.cancelled' : `occasion.kind.${occasion.kind}`) }}
      </UiTag>
      <h1 class="text-4xl md:text-5xl">
        {{ occasion.title }}
      </h1>
      <p class="text-lg text-white/90">
        {{ day(occasion.starts_at) }} · {{ clock(occasion.starts_at) }}
      </p>
      <div class="flex flex-wrap gap-2.5">
        <slot />
      </div>
    </div>
    <div
      v-if="pair.length > 1"
      class="flex items-center justify-center gap-3 p-6 md:gap-5"
    >
      <template
        v-for="(pet, index) in pair"
        :key="pet.id"
      >
        <UiIcon
          v-if="index"
          name="heart"
          :size="52"
          class="shrink-0 fill-mint text-mint"
        />
        <div class="min-w-0 text-center">
          <PetPhoto
            :pet="pet"
            eager
            class="mx-auto size-32 rounded-full ring-4 ring-white/80 md:size-40"
          />
          <b class="mt-3 block truncate text-xl">{{ pet.name }}</b>
        </div>
      </template>
    </div>
    <img
      v-else-if="picture"
      :src="picture.url"
      :alt="occasion.title"
      class="max-h-96 size-full max-md:order-first max-md:max-h-60"
    >
    <UiIcon
      v-else
      :name="occasion.icon"
      :size="170"
      class="m-auto text-white/25 max-md:hidden"
    />
  </section>
  <div class="grid items-start gap-4 lg:grid-cols-[1.2fr_1fr]">
    <UiPanel>
      <UiFacts :facts="facts" />
      <p
        v-if="occasion.about"
        dir="auto"
        class="whitespace-pre-line text-lg"
      >
        {{ occasion.about }}
      </p>
      <UiMap
        v-if="pins.length"
        :pins="pins"
        class="min-h-64"
      />
    </UiPanel>
    <UiPanel
      :title="$t('occasion.guests')"
      icon="paw-print"
    >
      <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-3">
        <li
          v-for="pet in [occasion.host, ...coming.map(guest => guest.pet)]"
          :key="pet.id"
        >
          <UiLink
            :to="`/pets/${pet.slug}`"
            class="flex flex-col items-center gap-1.5 rounded-tile p-2 text-center hover:bg-well"
          >
            <UiAvatar
              :media="pet.photo"
              :name="pet.name"
              :icon="pet.species.icon"
              :size="84"
            />
            <b class="w-full truncate">{{ pet.name }}</b>
            <small
              v-if="pet.id === occasion.host.id"
              class="text-sm text-mint-ink"
            >{{ $t('occasion.host') }}</small>
          </UiLink>
        </li>
      </ul>
      <slot name="guests" />
    </UiPanel>
  </div>
</template>
