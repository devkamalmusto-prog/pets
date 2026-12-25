<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'
import type { QrLook } from '#layers/core/shared/types/tags'

/** A choice made by looking: each option shows the real code in that look. */
defineProps<{ label: string, options: { value: string, look: QrLook }[], chosen: string, pet: Pet, bare?: boolean, names: Record<string, string> }>()
defineEmits<{ pick: [value: string] }>()
</script>

<template>
  <fieldset
    class="grid gap-2 md:gap-2.5"
    :class="bare ? 'grid-cols-4' : 'grid-cols-3 xl:grid-cols-4'"
  >
    <legend
      class="mb-1.5 font-bold"
      :class="{ 'sr-only': !bare }"
    >
      {{ label }}
    </legend>
    <button
      v-for="option in options"
      :key="option.value"
      type="button"
      :aria-pressed="chosen === option.value"
      class="flex min-w-0 flex-col items-center gap-1.5 rounded-tile bg-page p-2 text-sm font-bold hover:bg-well aria-pressed:bg-well aria-pressed:text-brand aria-pressed:shadow-[inset_0_0_0_3px_var(--color-brand)]"
      @click="$emit('pick', option.value)"
    >
      <QrTag
        :value="pet.qr.url"
        :look="option.look"
        :name="pet.name"
        :icon="pet.species.icon"
        :photo="pet.photo"
        :bare="bare"
        :class="bare ? 'h-14 sm:h-20' : 'h-20 sm:h-24'"
        class="w-full"
      />
      {{ names[option.value] }}
    </button>
  </fieldset>
</template>
