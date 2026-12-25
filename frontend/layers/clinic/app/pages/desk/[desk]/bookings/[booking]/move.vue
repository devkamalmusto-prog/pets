<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { desk: id, booking } = useRoute().params as { desk: string, booking: string }
const { t } = useI18n()
const { day, clock } = useFormat()
const leave = useLeave()
const { data: row } = useQuery(() => deskApi.booking(id, booking), { client: true, vital: true })
const form = useForm({
  to: () => deskApi.booking(id, booking),
  method: 'put',
  initial: () => ({ starts_at: null as string | null, vet_profile_id: null as string | null }),
  required: ['starts_at'],
})
watch(row, now => now && (form.values.vet_profile_id = now.doctor?.id ?? null), { immediate: true })
async function save() {
  const when = form.values.starts_at!
  if (await form.submit({ title: t('booking.move_ask'), body: `${day(when)} · ${clock(when)}`, yes: t('booking.move'), icon: 'calendar-clock' })) await leave(`/desk/${id}/bookings/${booking}`)
}
</script>

<template>
  <ClinicFrame
    v-slot="{ desk }"
    task
    wide
    :title="$t('booking.move')"
    :sub="row ? `${day(row.starts_at)} · ${clock(row.starts_at)}` : undefined"
    icon="calendar-clock"
    :back="`/desk/${id}/bookings/${booking}`"
  >
    <UiForm
      v-if="row"
      :form="form"
      @submit="save"
    >
      <UiSelect
        v-if="desk.doctors.length > 1"
        name="vet_profile_id"
        icon="stethoscope"
        :options="desk.doctors.map(one => ({ value: one.id, label: one.person.name, icon: 'stethoscope' }))"
        :label="$t('booking.doctor')"
      />
      <BookingTimes
        :model-value="form.values.starts_at"
        :practice="id"
        :offer="row.offer_id"
        :doctor="form.values.vet_profile_id"
        :days-ahead="desk.days_ahead"
        @update:model-value="form.change('starts_at', $event)"
      />
      <UiActions
        icon="check"
        :ready="form.ready.value"
        :label="$t('booking.move')"
      />
    </UiForm>
  </ClinicFrame>
</template>
