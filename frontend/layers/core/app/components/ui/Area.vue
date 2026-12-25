<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

const props = withDefaults(defineProps<FieldProps & { rows?: number, placeholder?: string, length?: number }>(), { rows: 3 })
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()
const { id, value, state, message, required, inForm, leave } = useField<string | null>(props, emit)
</script>

<template>
  <UiField
    :for="id"
    v-bind="{ label, icon, state, message, required, inForm }"
  >
    <textarea
      :id="id"
      v-model="value"
      :rows="rows"
      :placeholder="placeholder"
      :maxlength="length"
      dir="auto"
      :aria-describedby="`${id}-message`"
      :aria-invalid="state === 'bad'"
      class="w-full min-w-0 flex-1 resize-y bg-transparent py-3 text-ink outline-none placeholder:text-[#7a698c]"
      @blur="leave"
    />
  </UiField>
</template>
