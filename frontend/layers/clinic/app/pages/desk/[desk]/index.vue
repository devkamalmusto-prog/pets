<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { t } = useI18n()
const { day, number } = useFormat()
const { filters } = useFilters(['date'])
const on = computed(() => filters.date || dayFrom())
const { data, loading, error, refresh } = useQuery(() => deskApi.day(id), { client: true, query: () => ({ date: on.value }) })
useLive().on('notice', () => void refresh())

function go(by: number) {
  const next = new Date(`${on.value}T12:00:00Z`)
  next.setUTCDate(next.getUTCDate() + by)
  const to = next.toISOString().slice(0, 10)
  filters.date = to === dayFrom() ? '' : to
}
const count = (...states: string[]) => data.value?.bookings.filter(row => states.includes(row.status)).length ?? 0
const totals = computed(() => data.value
  ? [
      { icon: 'clock', label: t('desk.to_answer'), value: number(data.value.waiting), to: `/desk/${id}/bookings?status=requested`, alert: data.value.waiting > 0 },
      { icon: 'calendar-check', label: t('desk.expected'), value: number(count('confirmed')) },
      { icon: 'map-pinned', label: t('booking.status.arrived'), value: number(count('arrived')) },
      { icon: 'circle-check', label: t('booking.status.done'), value: number(count('done')) },
    ]
  : [])
</script>

<template>
  <ClinicFrame
    v-slot="{ desk }"
    :title="$t('desk.day')"
    icon="calendar-check"
  >
    <UiEmpty
      v-if="!desk.is_open"
      icon="calendar-plus"
      :title="$t('desk.start')"
      :body="$t('desk.start_body')"
    >
      <UiButton
        v-if="desk.abilities.includes('settings')"
        :to="`/desk/${id}/settings`"
        icon="settings"
      >
        {{ $t('desk.start_yes') }}
      </UiButton>
    </UiEmpty>
    <UiTotals
      v-if="data"
      :totals="totals"
    />
    <UiPanel>
      <div class="flex flex-wrap items-center gap-2">
        <UiButton
          tone="soft"
          icon="chevron-right"
          class="ltr:[&_svg]:rotate-180"
          :label="$t('desk.day_before')"
          @click="go(-1)"
        />
        <h2
          class="min-w-40 flex-1 text-center text-xl"
          aria-live="polite"
        >
          {{ day(on) }}
        </h2>
        <UiButton
          tone="soft"
          icon="chevron-left"
          class="ltr:[&_svg]:rotate-180"
          :label="$t('desk.day_after')"
          @click="go(1)"
        />
        <UiButton
          v-if="on !== dayFrom()"
          tone="line"
          icon="undo-2"
          @click="filters.date = ''"
        >
          {{ $t('time.today') }}
        </UiButton>
        <UiButton
          icon="calendar-plus"
          :to="`/desk/${id}/bookings/new?date=${on}`"
        >
          {{ $t('desk.write') }}
        </UiButton>
      </div>
      <p
        v-if="data"
        class="flex items-center gap-2 text-mute"
      >
        <UiIcon
          :name="data.opens ? 'clock' : 'moon'"
          :size="22"
        />
        {{ data.opens ? $t('desk.hours', { open: data.opens, close: data.closes }) : $t('desk.day_off') }}
      </p>
      <UiAsync
        :loading="loading"
        :error="error"
        :empty="data?.bookings.length === 0"
        icon="calendar-days"
        :title="$t('desk.free_day')"
        @retry="refresh"
      >
        <UiRows>
          <BookingRow
            v-for="row in data?.bookings"
            :key="row.id"
            desk
            hour
            :booking="row"
            :to="`/desk/${id}/bookings/${row.id}`"
          >
            <BookingSteps
              :booking="row"
              small
              @changed="refresh"
            />
          </BookingRow>
        </UiRows>
      </UiAsync>
    </UiPanel>
  </ClinicFrame>
</template>
