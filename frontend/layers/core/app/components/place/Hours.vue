<script setup lang="ts">
import type { Weekday, WorkingHours } from '#layers/core/shared/types/directory'

/** Opening hours of the week. A day that is switched off is a day off. */
const props = defineProps<{ name: string }>()
const form = inject(FORM)!
const { weekday } = useFormat()
const hours = computed(() => (form.values[props.name] ?? {}) as WorkingHours)
const days = Object.keys(WEEK) as Weekday[]

function set(day: Weekday, value: WorkingHours[Weekday] | null) {
  const { [day]: _old, ...rest } = hours.value
  form.change(props.name, value ? { ...rest, [day]: value } : rest)
}
const first = computed(() => Object.values(hours.value)[0] ?? { open: '09:00', close: '18:00' })
</script>

<template>
  <ul class="flex flex-col gap-2">
    <li
      v-for="day in days"
      :key="day"
      class="flex min-h-15 flex-wrap items-center justify-end gap-2 rounded-2xl bg-page px-3 py-1.5"
    >
      <button
        type="button"
        role="switch"
        :aria-checked="!!hours[day]"
        class="flex min-h-11 grow items-center gap-3 text-start font-bold"
        :class="{ 'max-sm:basis-full': hours[day] }"
        @click="set(day, hours[day] ? null : { ...first })"
      >
        <UiIcon
          :name="hours[day] ? 'circle-check' : 'circle-x'"
          :size="28"
          :class="hours[day] ? 'text-mint-ink' : 'text-mute'"
        />
        {{ weekday(WEEK[day]) }}
      </button>
      <template v-if="hours[day]">
        <input
          v-for="part in (['open', 'close'] as const)"
          :key="part"
          type="time"
          dir="ltr"
          :value="hours[day]![part]"
          :aria-label="`${weekday(WEEK[day])} ${$t(`place.${part}`)}`"
          class="h-11 w-30 rounded-xl max-sm:grow bg-card px-2 text-center font-bold line-inset"
          @change="set(day, { ...hours[day]!, [part]: ($event.target as HTMLInputElement).value })"
        >
      </template>
      <span
        v-else
        class="px-2 text-mute"
      >{{ $t('directory.closed') }}</span>
    </li>
  </ul>
</template>
