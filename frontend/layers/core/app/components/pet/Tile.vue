<script setup lang="ts">
import type { PetSummary } from '#layers/core/shared/types/pets'
import { UiLink } from '#components'

/** A pet in any grid. A side-by-side card on phones, a tall one on wide screens. */
defineProps<{ pet: PetSummary, to?: string }>()
const { age, area } = useFormat()
</script>

<template>
  <article class="grid grid-cols-[96px_minmax(0,1fr)] gap-x-3.5 gap-y-2 rounded-tile bg-card p-2.5 line-inset md:flex md:flex-col md:gap-3.5 md:rounded-panel md:p-3.5">
    <PetPhoto
      :pet="pet"
      class="row-span-3 min-h-24 rounded-[18px] md:h-52 md:rounded-[20px]"
    />
    <div class="flex items-start justify-between gap-2 md:gap-2.5">
      <div class="min-w-0">
        <h3 class="truncate text-xl md:text-2xl">
          <component
            :is="to ? UiLink : 'span'"
            :to="to"
            :class="{ 'hover:underline': to }"
          >
            {{ pet.name }}
          </component>
        </h3>
        <p class="truncate text-[0.90625rem] text-mute">
          {{ pet.breed ?? pet.species.name }}
        </p>
      </div>
      <PetStatus :status="pet.status" />
    </div>
    <p class="flex items-center gap-1.5 truncate text-[0.90625rem] text-mute">
      <UiIcon
        v-if="pet.gender"
        :name="GENDER_ICONS[pet.gender]"
        :size="18"
      />
      <span class="tabular-nums">{{ age(pet.birth_date) }}</span>
      <template v-if="area(pet.address)">
        <UiIcon
          name="map-pin"
          :size="18"
          class="ms-1"
        />
        <span class="truncate">{{ area(pet.address) }}</span>
      </template>
    </p>
    <div
      v-if="$slots.default"
      class="mt-auto flex gap-2"
    >
      <slot />
    </div>
  </article>
</template>
