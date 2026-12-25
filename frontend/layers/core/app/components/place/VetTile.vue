<script setup lang="ts">
import type { Vet } from '#layers/core/shared/types/directory'

defineProps<{ row: Vet }>()
const { area, distance } = useFormat()
</script>

<template>
  <article class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset md:rounded-panel">
    <div class="flex items-center gap-3.5">
      <UiAvatar
        :media="row.person.avatar"
        :name="row.person.name"
        icon="stethoscope"
        :size="72"
        ring="mint"
      />
      <div class="min-w-0">
        <h3 class="truncate text-xl">
          <UiLink
            :to="`/vets/${row.slug}`"
            class="hover:underline"
          >
            {{ $t('directory.doctor', { name: row.person.name }) }}
          </UiLink>
        </h3>
        <p class="truncate text-[0.90625rem] text-mute">
          {{ row.specialty?.name ?? $t('directory.vet') }}
        </p>
      </div>
    </div>
    <div class="flex flex-wrap gap-1.5">
      <RatingStars :rating="row.rating" />
      <UiTag
        tone="mint"
        icon="badge-check"
      >
        {{ $t('directory.verified') }}
      </UiTag>
      <UiTag v-if="row.experience_years">
        {{ $t('directory.experience', { n: row.experience_years }, row.experience_years) }}
      </UiTag>
      <UiTag
        v-if="row.distance_km !== null"
        icon="navigation"
      >
        {{ distance(row.distance_km) }}
      </UiTag>
    </div>
    <p class="flex items-center gap-1.5 text-mute">
      <UiIcon
        name="map-pin"
        :size="20"
      />
      <span class="truncate">{{ area(row.address) }}</span>
    </p>
    <div class="mt-auto flex gap-2">
      <UiButton
        v-if="row.takes_bookings"
        :to="`/app/book/vets/${row.slug}`"
        tone="mint"
        size="sm"
        icon="calendar-plus"
      >
        {{ $t('directory.book') }}
      </UiButton>
      <UiButton
        :to="`/vets/${row.slug}`"
        tone="soft"
        size="sm"
        class="flex-1"
      >
        {{ $t('directory.open') }}
      </UiButton>
      <UiButton
        v-if="row.phone"
        :to="`tel:${row.phone}`"
        tone="line"
        size="sm"
        icon="phone"
        :label="$t('common.call')"
      />
    </div>
  </article>
</template>
