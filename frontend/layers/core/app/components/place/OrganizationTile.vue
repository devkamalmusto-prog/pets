<script setup lang="ts">
import type { Organization } from '#layers/core/shared/types/directory'

const props = defineProps<{ row: Organization }>()
const { area, distance } = useFormat()
const main = computed(() => props.row.branches.find(branch => branch.is_main) ?? props.row.branches[0])
</script>

<template>
  <article class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset md:rounded-panel">
    <div class="flex items-center gap-3.5">
      <UiAvatar
        v-if="row.logo"
        :media="row.logo"
        :name="row.name"
        :size="72"
      />
      <UiWell
        v-else
        :icon="row.icon"
        :size="72"
      />
      <div class="min-w-0">
        <h3 class="truncate text-xl">
          <UiLink
            :to="`/directory/${row.slug}`"
            class="hover:underline"
          >
            {{ row.name }}
          </UiLink>
        </h3>
        <p class="text-[0.90625rem] text-mute">
          {{ $t(`directory.kind.${row.kind}`) }}
        </p>
      </div>
    </div>
    <div class="flex flex-wrap gap-1.5">
      <RatingStars :rating="row.rating" />
      <UiTag
        v-if="row.verified"
        tone="mint"
        icon="badge-check"
      >
        {{ $t('directory.verified') }}
      </UiTag>
      <UiTag
        v-if="row.is_emergency"
        tone="red"
        icon="ambulance"
      >
        {{ $t('directory.emergency') }}
      </UiTag>
      <UiTag
        v-if="row.distance_km !== null"
        icon="navigation"
      >
        {{ distance(row.distance_km) }}
      </UiTag>
    </div>
    <p
      v-if="main"
      class="flex items-center gap-1.5 text-mute"
    >
      <UiIcon
        name="map-pin"
        :size="20"
      />
      <span class="truncate">{{ area(main.address) }}</span>
    </p>
    <div class="mt-auto flex gap-2">
      <UiButton
        v-if="row.takes_bookings"
        :to="`/app/book/organizations/${row.slug}`"
        tone="mint"
        size="sm"
        icon="calendar-plus"
      >
        {{ $t('directory.book') }}
      </UiButton>
      <UiButton
        :to="`/directory/${row.slug}`"
        tone="soft"
        size="sm"
        class="flex-1"
      >
        {{ $t('directory.open') }}
      </UiButton>
      <UiButton
        :to="`tel:${row.phone}`"
        tone="line"
        size="sm"
        icon="phone"
        :label="$t('common.call')"
      />
    </div>
  </article>
</template>
