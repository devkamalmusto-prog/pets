<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

/** One colour: the picker of the device beside its written value. */
const props = defineProps<FieldProps>()
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()
const { id, value, state, message, required, inForm, leave } = useField<string>(props, emit)
</script>

<template>
  <UiField
    :for="id"
    v-bind="{ label, state, message, required, inForm }"
  >
    <input
      :id="id"
      v-model="value"
      type="color"
      class="size-10 shrink-0 cursor-pointer rounded-xl border-0 bg-transparent p-0"
      @blur="leave"
    >
    <bdi
      dir="ltr"
      class="flex-1 font-bold uppercase tabular-nums"
    >{{ value }}</bdi>
  </UiField>
</template>
