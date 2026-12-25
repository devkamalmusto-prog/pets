<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const route = useRoute()
const { t } = useI18n()
const leave = useLeave()
const offers = useQuery(() => deskApi.offers(id), { client: true, query: () => ({ per_page: 50 }) })
const WHO = [['code', 'qr-code'], ['guest', 'user-plus']] as const
const who = ref<'code' | 'guest'>(route.query.guest ? 'guest' : 'code')
const form = useForm({
  to: () => deskApi.write(id),
  initial: () => ({
    pet_code: String(route.query.code ?? ''),
    guest_name: '',
    guest_phone: '',
    guest_pet: '',
    offer_id: null as string | null,
    vet_profile_id: null as string | null,
    starts_at: route.query.date ? `${String(route.query.date)}T09:00` : minuteNow(),
    notes: '',
  }),
  required: ['starts_at'],
  shape: ({ pet_code, guest_name, guest_phone, guest_pet, starts_at, ...rest }) => ({
    ...rest,
    starts_at: fromMinute(starts_at),
    ...(who.value === 'code' ? { pet_code } : { guest_name, guest_phone, guest_pet }),
  }),
})
watchEffect(() => {
  form.require('pet_code', who.value === 'code')
  form.require('guest_name', who.value === 'guest')
})
const choices = computed(() => (offers.data.value ?? []).filter(row => row.is_active).map(row => ({ value: row.id, label: row.name, icon: row.icon })))
async function save() {
  const answer = await form.submit({ title: t('desk.write_ask'), yes: t('desk.write_yes'), icon: 'calendar-plus' })
  if (answer) await leave(`/desk/${id}/bookings/${answer.data.id}`)
}
</script>

<template>
  <ClinicFrame
    v-slot="{ desk }"
    task
    wide
    :title="$t('desk.write')"
    icon="calendar-plus"
    :back="`/desk/${id}`"
  >
    <UiTabs
      v-model="who"
      :tabs="WHO.map(([key, icon]) => ({ key, icon, label: $t(`desk.who.${key}`) }))"
      :label="$t('desk.write')"
    />
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiText
        v-if="who === 'code'"
        name="pet_code"
        icon="qr-code"
        ltr
        :length="8"
        :label="$t('pet.code')"
        :hint="$t('desk.code_hint')"
      />
      <div
        v-else
        class="grid gap-x-4 gap-y-1.5 md:grid-cols-3"
      >
        <UiText
          name="guest_name"
          icon="user"
          :length="80"
          :label="$t('desk.guest_name')"
        />
        <UiText
          name="guest_phone"
          type="tel"
          icon="phone"
          :label="$t('desk.guest_phone')"
        />
        <UiText
          name="guest_pet"
          icon="paw-print"
          :length="60"
          :label="$t('desk.guest_pet')"
        />
      </div>
      <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-3">
        <UiText
          name="starts_at"
          type="datetime-local"
          icon="calendar-clock"
          :label="$t('booking.when')"
        />
        <UiSelect
          name="offer_id"
          icon="list-checks"
          :options="choices"
          :label="$t('booking.service')"
        />
        <UiSelect
          v-if="desk.doctors.length > 1"
          name="vet_profile_id"
          icon="stethoscope"
          :options="desk.doctors.map(one => ({ value: one.id, label: one.person.name, icon: 'stethoscope' }))"
          :label="$t('booking.doctor')"
        />
      </div>
      <UiArea
        name="notes"
        :rows="2"
        :length="500"
        :label="$t('booking.notes')"
      />
      <UiActions
        icon="calendar-check"
        :ready="form.ready.value"
        :label="$t('desk.write_yes')"
      />
    </UiForm>
  </ClinicFrame>
</template>
