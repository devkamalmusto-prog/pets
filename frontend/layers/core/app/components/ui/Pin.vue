<script setup lang="ts">
import type { GeoPoint } from '#layers/core/shared/types/api'
import type { FieldProps } from '../../composables/useField'

/** One spot on the map, by touch or from the device. */
const props = defineProps<FieldProps & { center?: GeoPoint | null }>()
const emit = defineEmits<{ 'update:modelValue': [value: GeoPoint | null] }>()
const { value, state, message } = useField<GeoPoint | null>(props, emit)
const { find, finding } = useHere()

async function here() {
  const found = await find()
  if (found) value.value = found
}
</script>

<template>
  <div class="flex flex-col gap-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <b>{{ label ?? $t('place.pin') }}</b>
      <UiButton
        size="sm"
        tone="soft"
        icon="locate-fixed"
        :busy="finding"
        @click="here"
      >
        {{ $t('place.here') }}
      </UiButton>
    </div>
    <UiMap
      v-model="value"
      pick
      :center="center"
      class="h-64"
    />
    <p
      aria-live="polite"
      class="text-sm"
      :class="state === 'bad' ? 'font-bold text-red' : 'text-mute'"
    >
      {{ message || $t(value ? 'place.pinned' : 'place.pin_hint') }}
    </p>
  </div>
</template>
