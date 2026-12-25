<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

/** A small number, changed with two large buttons. */
const props = withDefaults(defineProps<FieldProps & { min?: number, max?: number }>(), { min: 1, max: 99 })
const emit = defineEmits<{ 'update:modelValue': [value: number] }>()
const { id, value, state, message, required, inForm } = useField<number>(props, emit)
const now = computed(() => Number(value.value) || props.min)
</script>

<template>
  <UiField
    :for="id"
    bare
    v-bind="{ label, state, message, required, inForm }"
  >
    <div class="flex w-fit items-center gap-2">
      <UiButton
        tone="soft"
        icon="minus"
        :label="$t('form.less')"
        :disabled="now <= min"
        @click="value = now - 1"
      />
      <output
        :id="id"
        class="min-w-14 text-center text-2xl font-extrabold tabular-nums"
      >{{ now }}</output>
      <UiButton
        tone="soft"
        icon="plus"
        :label="$t('form.more')"
        :disabled="now >= max"
        @click="value = now + 1"
      />
    </div>
  </UiField>
</template>
