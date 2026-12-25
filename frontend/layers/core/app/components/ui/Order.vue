<script setup lang="ts">
import type { FieldProps } from '../../composables/useField'

/** Parts to show or hide, and their order. The value holds the shown ones from first to last. */
const props = defineProps<FieldProps & { options: { value: string, label: string, icon?: string }[] }>()
const emit = defineEmits<{ 'update:modelValue': [value: string[]] }>()
const { id, value, state, message, required, inForm } = useField<string[]>(props, emit)

const shown = computed(() => (value.value ?? []).flatMap(key => props.options.find(option => option.value === key) ?? []))
const hidden = computed(() => props.options.filter(option => !value.value?.includes(option.value)))
const move = (at: number, step: number) => {
  const next = shown.value.map(option => option.value)
  next.splice(at + step, 0, ...next.splice(at, 1))
  value.value = next
}
const show = (key: string) => value.value = [...value.value ?? [], key]
const hide = (key: string) => value.value = value.value.filter(one => one !== key)
</script>

<template>
  <UiField
    :for="id"
    group
    bare
    v-bind="{ label, state, message, required, inForm }"
  >
    <TransitionGroup
      :id="id"
      tag="ol"
      move-class="transition-transform duration-150"
      class="flex flex-col gap-1.5"
    >
      <li
        v-for="(option, at) in [...shown, ...hidden]"
        :key="option.value"
        class="flex min-h-14 items-center gap-2 rounded-2xl ps-4 pe-1.5"
        :class="at < shown.length ? 'bg-well text-brand' : 'bg-page text-mute'"
      >
        <UiIcon
          v-if="option.icon"
          :name="option.icon"
          :size="28"
        />
        <b class="min-w-0 flex-1 truncate">{{ option.label }}</b>
        <template v-if="at < shown.length">
          <UiButton
            tone="ghost"
            size="sm"
            icon="chevron-up"
            :disabled="at === 0"
            class="disabled:bg-transparent disabled:opacity-40"
            :label="$t('form.move_up', { name: option.label })"
            @click="move(at, -1)"
          />
          <UiButton
            tone="ghost"
            size="sm"
            icon="chevron-down"
            :disabled="at === shown.length - 1"
            class="disabled:bg-transparent disabled:opacity-40"
            :label="$t('form.move_down', { name: option.label })"
            @click="move(at, 1)"
          />
          <UiButton
            tone="ghost"
            size="sm"
            icon="eye"
            :label="$t('form.hide_part', { name: option.label })"
            @click="hide(option.value)"
          />
        </template>
        <UiButton
          v-else
          tone="ghost"
          size="sm"
          icon="eye-off"
          :label="$t('form.show_part', { name: option.label })"
          @click="show(option.value)"
        />
      </li>
    </TransitionGroup>
  </UiField>
</template>
