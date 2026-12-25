<script setup lang="ts">
import type { FieldState } from '../../composables/useForm'

/** The frame of every input: label, state colour, icon and the one line for messages. */
defineProps<{ for: string, label?: string, icon?: string, state: FieldState, message: string, required: boolean, inForm: boolean, locked?: boolean, group?: boolean, bare?: boolean }>()
const STATES: Record<FieldState, string> = {
  idle: 'text-mute shadow-[inset_0_0_0_1.5px_var(--color-edge)] focus-within:text-brand focus-within:shadow-[inset_0_0_0_2.5px_var(--color-brand)]',
  wait: 'text-brand shadow-[inset_0_0_0_2.5px_var(--color-brand)]',
  ok: 'text-mint-ink shadow-[inset_0_0_0_2px_var(--color-mint-deep)]',
  bad: 'text-red shadow-[inset_0_0_0_2px_var(--color-red)]',
}
</script>

<template>
  <div
    class="min-w-0"
    :role="group ? 'group' : undefined"
    :aria-labelledby="group ? `${$props.for}-label` : undefined"
  >
    <component
      :is="group ? 'div' : 'label'"
      v-if="label"
      :id="`${$props.for}-label`"
      :for="group ? undefined : $props.for"
      class="mb-1.5 flex justify-between gap-2 font-bold"
    >
      {{ label }}
      <small
        v-if="inForm && !locked"
        class="text-sm font-medium text-mute"
      >{{ $t(required ? 'form.required' : 'form.optional') }}</small>
      <small
        v-else-if="locked"
        class="text-sm font-medium text-mute"
      >{{ $t('form.automatic') }}</small>
    </component>
    <slot v-if="bare" />
    <div
      v-else
      class="flex min-h-13.5 items-center gap-2.5 rounded-control px-3.5 transition-shadow duration-100"
      :class="locked ? 'bg-page text-mute shadow-[inset_0_0_0_1.5px_var(--color-line)]' : ['bg-card', STATES[state]]"
    >
      <UiIcon
        v-if="locked || icon"
        :name="locked ? 'lock' : icon!"
      />
      <slot />
      <UiIcon
        v-if="state !== 'idle'"
        :name="state === 'wait' ? 'loader-circle' : state === 'ok' ? 'circle-check' : 'circle-alert'"
        :size="22"
        :class="{ 'animate-spin': state === 'wait' }"
      />
    </div>
    <p
      v-if="inForm || message"
      :id="`${$props.for}-message`"
      aria-live="polite"
      class="mt-1 min-h-5.5 text-sm"
      :class="state === 'bad' ? 'font-bold text-red' : 'text-mute'"
    >
      {{ message }}
    </p>
  </div>
</template>
