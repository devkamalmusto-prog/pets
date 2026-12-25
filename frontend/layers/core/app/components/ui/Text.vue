<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

/** One line of text, a number, a date, a phone, a password. */
const props = withDefaults(defineProps<FieldProps & {
  type?: 'text' | 'email' | 'tel' | 'password' | 'number' | 'date' | 'datetime-local' | 'time' | 'search' | 'url'
  placeholder?: string
  autocomplete?: string
  mode?: 'numeric' | 'decimal' | 'text' | 'search'
  max?: string | number
  min?: string | number
  length?: number
  /** Codes, links and numbers read left to right in every language. */
  ltr?: boolean
}>(), { type: 'text' })
const emit = defineEmits<{ 'update:modelValue': [value: string | number | null] }>()

const { id, value, state, message, required, inForm, leave } = useField<string | number | null>(props, emit)
const shown = ref(false)
const ltr = computed(() => props.ltr || ['email', 'tel', 'url', 'number', 'password'].includes(props.type))
</script>

<template>
  <UiField
    :for="id"
    v-bind="{ label, icon, state, message, required, inForm, locked: disabled }"
  >
    <input
      :id="id"
      v-model="value"
      :type="type === 'number' ? 'text' : shown ? 'text' : type"
      :inputmode="mode ?? (type === 'number' ? 'decimal' : undefined)"
      :placeholder="placeholder"
      :autocomplete="autocomplete ?? 'off'"
      :readonly="disabled"
      :maxlength="length"
      :max="max"
      :min="min"
      :dir="ltr ? 'ltr' : 'auto'"
      :aria-describedby="`${id}-message`"
      :aria-invalid="state === 'bad'"
      :aria-required="required"
      class="h-full min-h-12 w-full min-w-0 flex-1 bg-transparent text-ink outline-none placeholder:text-[#7a698c] rtl:text-right"
      @blur="leave"
    >
    <button
      v-if="type === 'password'"
      type="button"
      :aria-label="$t(shown ? 'form.hide' : 'form.show')"
      class="-me-1 grid size-10 place-items-center rounded-xl hover:bg-well"
      @click="shown = !shown"
    >
      <UiIcon :name="shown ? 'eye-off' : 'eye'" />
    </button>
    <slot />
  </UiField>
</template>
