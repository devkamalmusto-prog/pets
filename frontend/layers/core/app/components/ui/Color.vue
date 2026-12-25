<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

/** One colour: the picker of the device beside its written value. With `none` it may also be left out, and says what happens then. */
const props = defineProps<FieldProps & { none?: string }>()
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()
const { id, value, state, message, required, inForm, leave } = useField<string | null>(props, emit)
</script>

<template>
  <UiField
    :for="id"
    v-bind="{ label, state, message, required, inForm }"
  >
    <span class="relative grid size-10 shrink-0 place-items-center overflow-hidden rounded-xl">
      <span
        v-if="!value"
        class="grid size-full place-items-center rounded-xl border-2 border-dashed border-edge text-brand"
      >
        <UiIcon
          name="plus"
          :size="22"
        />
      </span>
      <input
        :id="id"
        :value="value ?? '#ffffff'"
        type="color"
        class="absolute inset-0 size-full cursor-pointer rounded-xl border-0 bg-transparent p-0"
        :class="{ 'opacity-0': !value }"
        @input="value = ($event.target as HTMLInputElement).value"
        @blur="leave"
      >
    </span>
    <bdi
      v-if="value"
      dir="ltr"
      class="min-w-0 flex-1 truncate font-bold uppercase tabular-nums"
    >{{ value }}</bdi>
    <span
      v-else
      class="min-w-0 flex-1 truncate text-mute"
    >{{ none }}</span>
    <button
      v-if="none && value"
      type="button"
      class="-me-1.5 grid size-9 shrink-0 place-items-center rounded-xl text-mute hover:bg-well hover:text-brand"
      :aria-label="$t('common.clear')"
      @click.prevent="value = null"
    >
      <UiIcon
        name="x"
        :size="22"
      />
    </button>
  </UiField>
</template>
