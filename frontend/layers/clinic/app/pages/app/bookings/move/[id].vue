<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { day, clock } = useFormat()
const leave = useLeave()
const { data: row, loading, error, refresh } = useQuery(() => bookingApi.one(id), { client: true, vital: true })
const form = useForm({ to: () => bookingApi.one(id), method: 'put', initial: () => ({ starts_at: null as string | null }), required: ['starts_at'] })
async function save() {
  const when = form.values.starts_at!
  if (await form.submit({ title: t('booking.move_ask'), body: `${day(when)} · ${clock(when)}`, yes: t('booking.move'), icon: 'calendar-clock' })) await leave(`/app/bookings/${id}`)
}
usePageSeo(() => ({ title: t('booking.move'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      :title="$t('booking.move')"
      :sub="`${day(row.starts_at)} · ${clock(row.starts_at)}`"
      icon="calendar-clock"
      wide
      :back="`/app/bookings/${id}`"
    >
      <UiForm
        :form="form"
        @submit="save"
      >
        <BookingTimes
          :model-value="form.values.starts_at"
          :practice="row.practice_id"
          :offer="row.offer_id"
          :doctor="row.doctor?.id"
          :days-ahead="row.practice?.days_ahead ?? 30"
          @update:model-value="form.change('starts_at', $event)"
        />
        <UiActions
          icon="check"
          :ready="form.ready.value"
          :label="$t('booking.move')"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
