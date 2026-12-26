<script setup lang="ts">
/** Free times of one place, a week at a glance and one tap to choose. */
const props = defineProps<{ practice: string, offer?: string | null, doctor?: string | null, daysAhead: number }>()
const picked = defineModel<string | null>({ required: true })
const { weekday, date, clock, parts } = useFormat()
const WEEK_LONG = 7
const week = ref(0)
const from = computed(() => dayFrom(week.value * WEEK_LONG))
const times = useQuery(() => bookingApi.times(props.practice), {
  client: true,
  query: () => ({ from: from.value, days: WEEK_LONG, offer_id: props.offer, vet_profile_id: props.doctor }),
})
const days = computed(() => Array.from({ length: WEEK_LONG }, (_, index) => {
  const on = dayFrom(week.value * WEEK_LONG + index)
  return { on, name: weekday(new Date(`${on}T12:00:00Z`).getUTCDay(), 'short'), number: parts(on).day, times: times.data.value?.[on] ?? [] }
}))
const day = ref<string | null>(null)
const open = computed(() => days.value.find(one => one.on === day.value && one.times.length) ?? days.value.find(one => one.times.length))
const lastWeek = computed(() => Math.floor(props.daysAhead / WEEK_LONG))
watch(() => [props.offer, props.doctor], () => picked.value = null)
</script>

<template>
  <div class="flex flex-col gap-3">
    <div class="flex items-center gap-2">
      <UiButton
        tone="soft"
        icon="chevron-right"
        class="ltr:[&_svg]:rotate-180"
        :label="$t('booking.week_before')"
        :disabled="week === 0"
        @click="week--"
      />
      <p
        class="flex-1 text-center font-bold"
        aria-live="polite"
      >
        {{ date(days[0]!.on, 'medium') }} – {{ date(days.at(-1)!.on, 'medium') }}
      </p>
      <UiButton
        tone="soft"
        icon="chevron-left"
        class="ltr:[&_svg]:rotate-180"
        :label="$t('booking.week_after')"
        :disabled="week >= lastWeek"
        @click="week++"
      />
    </div>
    <div class="grid grid-cols-7 gap-1 md:gap-2">
      <button
        v-for="one in days"
        :key="one.on"
        type="button"
        :disabled="!one.times.length"
        :aria-pressed="open?.on === one.on"
        class="flex min-h-18 flex-col items-center justify-center rounded-2xl bg-page font-bold disabled:text-hint disabled:opacity-60 aria-pressed:bg-brand aria-pressed:text-white"
        @click="day = one.on"
      >
        <small class="max-w-full truncate text-[0.6875rem] md:text-sm">{{ one.name }}</small>
        <span class="text-xl tabular-nums">{{ one.number }}</span>
      </button>
    </div>
    <UiAsync
      :loading="times.loading.value"
      :error="times.error.value"
      :empty="!open"
      icon="calendar-days"
      :title="$t('booking.no_times')"
      :body="$t('booking.no_times_body')"
      :rows="2"
      @retry="times.refresh"
    >
      <div
        class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6"
        :class="{ 'opacity-60': times.busy.value }"
      >
        <button
          v-for="time in open?.times"
          :key="time"
          type="button"
          :aria-pressed="picked === time"
          class="min-h-12 rounded-xl bg-page font-bold tabular-nums hover:bg-well aria-pressed:bg-mint aria-pressed:text-deep"
          @click="picked = time"
        >
          {{ clock(time) }}
        </button>
      </div>
    </UiAsync>
  </div>
</template>
