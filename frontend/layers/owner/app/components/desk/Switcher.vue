<script setup lang="ts">
import type { PetSummary } from '#layers/core/shared/types/pets'

/** The owner's pets as faces. One tap moves the whole screen to another pet. */
defineProps<{ pets: PetSummary[] }>()
const chosen = defineModel<string>({ required: true })
const ring = (pet: PetSummary) => pet.status === 'lost' ? 'red' : pet.is_age_verified ? 'mint' : undefined
</script>

<template>
  <nav
    class="no-bar -mx-1 flex gap-2 overflow-x-auto p-1"
    :aria-label="$t('nav.my_pets')"
  >
    <button
      v-for="pet in pets"
      :key="pet.id"
      type="button"
      :aria-pressed="pet.id === chosen"
      class="flex shrink-0 items-center gap-3 rounded-tile bg-card p-2 pe-5 text-start line-inset hover:bg-well aria-pressed:shadow-[inset_0_0_0_2.5px_var(--color-brand)]"
      @click="chosen = pet.id"
    >
      <UiAvatar
        :media="pet.photo"
        :icon="pet.species.icon"
        :size="56"
        :ring="ring(pet)"
      />
      <span>
        <b class="block text-lg leading-tight">{{ pet.name }}</b>
        <small class="text-sm text-mute">{{ pet.species.name }}</small>
      </span>
    </button>
    <UiLink
      to="/app/pets/new"
      class="flex min-h-18 shrink-0 items-center gap-2.5 rounded-tile bg-well px-5 font-bold text-brand hover:bg-well-2"
    >
      <UiIcon
        name="plus"
        :size="30"
      />
      {{ $t('owner.add') }}
    </UiLink>
  </nav>
</template>
