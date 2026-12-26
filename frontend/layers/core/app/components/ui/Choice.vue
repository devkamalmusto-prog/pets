<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { FieldProps } from '../../composables/useField'

export interface Choice { value: string, label: string, icon: string, media?: Media | null }

/** Large picture buttons for a short list: species, gender, kind of place. */
const props = withDefaults(defineProps<FieldProps & { choices: Choice[], columns?: number, wide?: number, small?: boolean, first?: number }>(), { columns: 4 })
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>()
const { id, value, state, message, required, inForm } = useField<string | null>(props, emit)

/** A long list opens with its first rows, unless the choice made is further down. */
const all = ref(false)
const folded = computed(() => !!props.first && !all.value && props.choices.length > props.first + 1)
const shown = computed(() => {
  if (!folded.value) return props.choices
  const head = props.choices.slice(0, props.first)
  const picked = props.choices.find(choice => choice.value === value.value)
  return picked && !head.includes(picked) ? [...head.slice(0, -1), picked] : head
})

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
        v-for="choice in shown"
        :key="choice.value"
        type="button"
        :aria-pressed="value === choice.value"
        class="flex items-center justify-center gap-1.5 rounded-[18px] bg-page px-1.5 text-[0.9375rem] font-bold shadow-[inset_0_0_0_2px_transparent] hover:shadow-[inset_0_0_0_2px_var(--color-line)] aria-pressed:bg-well aria-pressed:text-brand aria-pressed:shadow-[inset_0_0_0_2.5px_var(--color-brand)]"
        :class="small ? ['min-h-13.5', { 'max-md:text-sm': columns > 2 }] : 'flex-col pb-2.5 pt-3'"
        @click="pick(choice.value)"
      >
        <UiAvatar
          v-if="choice.media"
          :media="choice.media"
          :size="small ? 32 : 60"
        />
        <UiIcon
          v-else
          :name="choice.icon"
          :size="small ? 24 : 46"
        />
        <span class="line-clamp-2 max-w-full text-balance leading-tight">{{ choice.label }}</span>
      </button>
      <button
        v-if="folded"
        type="button"
        class="flex flex-col items-center justify-center gap-1.5 rounded-[18px] bg-well px-1.5 pb-2.5 pt-3 text-[0.9375rem] font-bold text-brand hover:bg-well-2"
        @click="all = true"
      >
        <UiIcon
          name="plus"
          :size="small ? 24 : 46"
        />
        {{ $t('common.more_n', { n: choices.length - shown.length }) }}
      </button>
    </div>
  </UiField>
</template>
