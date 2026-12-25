<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

const props = defineProps<FieldProps>()
const emit = defineEmits<{ 'update:modelValue': [value: boolean] }>()
const { id, value } = useField<boolean>(props, emit)
</script>

<template>
  <button
    :id="id"
    type="button"
    role="switch"
    :aria-checked="!!value"
    :disabled="disabled"
    class="flex min-h-15 w-full items-center gap-3 rounded-2xl bg-page px-4 py-2 text-start disabled:opacity-60"
    @click="value = !value"
  >
    <UiIcon
      v-if="icon"
      :name="icon"
      :size="28"
      class="text-brand"
    />
    <span class="flex-1">
      <b class="block leading-snug">{{ label }}</b>
      <small
        v-if="hint"
        class="text-sm text-mute"
      >{{ hint }}</small>
    </span>
    <span
      class="flex h-8 w-14 items-center rounded-full p-1 transition-colors"
      :class="value ? 'justify-end bg-mint-deep' : 'justify-start bg-edge'"
    ><span class="size-6 rounded-full bg-white" /></span>
  </button>
</template>
