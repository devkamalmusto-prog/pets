<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

export interface Choice { value: string, label: string, icon: string }

/** Large picture buttons for a short list: species, gender, kind of place. */
const props = withDefaults(defineProps<FieldProps & { choices: Choice[], columns?: number, wide?: number, small?: boolean }>(), { columns: 4 })
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()
const { id, value, state, message, required, inForm } = useField<string | null>(props, emit)

function pick(choice: string) {
  value.value = value.value === choice && !required.value ? null : choice
}
</script>

<template>
  <UiField
    :for="id"
    group
    bare
    v-bind="{ label, state, message, required, inForm }"
  >
    <div
      class="grid grid-cols-(--narrow) gap-2 md:grid-cols-(--wide) md:gap-2.5"
      :style="{ '--narrow': `repeat(${columns}, minmax(0, 1fr))`, '--wide': `repeat(${wide ?? columns}, minmax(0, 1fr))` }"
    >
      <button
        v-for="choice in choices"
        :key="choice.value"
        type="button"
        :aria-pressed="value === choice.value"
        class="flex items-center justify-center gap-1.5 rounded-[18px] bg-page px-1.5 text-[15px] font-bold shadow-[inset_0_0_0_2px_transparent] hover:shadow-[inset_0_0_0_2px_var(--color-line)] aria-pressed:bg-well aria-pressed:text-brand aria-pressed:shadow-[inset_0_0_0_2.5px_var(--color-brand)]"
        :class="small ? 'min-h-13.5' : 'flex-col pb-2.5 pt-3'"
        @click="pick(choice.value)"
      >
        <UiIcon
          :name="choice.icon"
          :size="small ? 24 : 46"
        />
        <span class="max-w-full truncate">{{ choice.label }}</span>
      </button>
    </div>
  </UiField>
</template>
