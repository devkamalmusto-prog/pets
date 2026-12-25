<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { desk: id, booking } = useRoute().params as { desk: string, booking: string }
const { t } = useI18n()
const { day, clock, syp, due } = useFormat()
const { can } = useSession()
const localePath = useLocalePath()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => deskApi.booking(id, booking), { client: true, vital: true })
const isOpen = computed(() => !!row.value && ['requested', 'confirmed'].includes(row.value.status))
const facts = computed(() => row.value
  ? [
      { label: t('booking.when'), value: `${day(row.value.starts_at)} · ${clock(row.value.starts_at)} – ${clock(row.value.ends_at)}`, icon: 'calendar-clock' },
      { label: t('booking.service'), value: row.value.title, icon: row.value.icon },
      { label: t('bill.client'), value: row.value.client?.name ?? row.value.guest?.name, icon: 'user' },
      { label: t('desk.guest_phone'), value: row.value.client?.phone ?? row.value.guest?.phone, icon: 'phone', ltr: true },
      { label: t('booking.doctor'), value: row.value.doctor?.person.name, icon: 'stethoscope' },
      { label: t('booking.price'), value: row.value.price_syp === null ? null : syp(row.value.price_syp), icon: 'banknote' },
      { label: t('booking.notes'), value: row.value.notes, icon: 'notebook-pen' },
      { label: t('booking.reply'), value: row.value.reply, icon: 'reply' },
    ]
  : [])
const phone = computed(() => row.value?.client?.phone ?? row.value?.guest?.phone)

async function openFile() {
  const done = await act({ method: 'post', to: deskApi.file(id, booking), ask: { title: t('desk.file_ask', { name: row.value!.pet!.name }), body: t('desk.file_body'), yes: t('desk.file'), icon: 'folder-open' } })
  if (done) await navigateTo(localePath(`/vet/pets/${done.data.pet_id}`))
}
</script>

<template>
  <ClinicFrame
    v-slot="{ desk }"
    task
    :title="row?.pet?.name ?? row?.guest?.pet ?? row?.guest?.name ?? $t('booking.one')"
    :sub="row && isOpen ? due(row.days_left) : undefined"
    icon="calendar-check"
    wide
    :back="`/desk/${id}/bookings`"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <template v-if="row">
        <div class="flex flex-wrap items-center gap-3">
          <UiAvatar
            v-if="row.pet"
            :media="row.pet.photo"
            :icon="row.pet.species.icon"
            :size="84"
            ring="mint"
          />
          <div class="min-w-40 flex-1">
            <b class="block text-xl">{{ row.pet?.name ?? row.guest?.pet ?? $t('desk.guest') }}</b>
            <span class="text-mute">{{ row.pet?.breed ?? row.pet?.species.name }}</span>
          </div>
          <BookingState :status="row.status" />
        </div>
        <UiFacts :facts="facts" />
        <div
          v-if="row.next.length"
          class="flex flex-wrap gap-2 rounded-tile bg-page p-3"
        >
          <BookingSteps
            :booking="row"
            @changed="refresh"
          />
        </div>
        <div class="flex flex-wrap gap-2">
          <UiButton
            v-if="row.opens_file && can('medical.sign')"
            icon="folder-open"
            @click="openFile"
          >
            {{ $t('desk.file') }}
          </UiButton>
          <UiButton
            v-if="row.pet"
            tone="soft"
            icon="paw-print"
            :to="`/desk/${id}/patients/${row.pet.id}`"
          >
            {{ $t('desk.patient') }}
          </UiButton>
          <UiButton
            v-if="isOpen"
            tone="soft"
            icon="calendar-clock"
            :to="`/desk/${id}/bookings/${row.id}/move`"
          >
            {{ $t('booking.move') }}
          </UiButton>
          <UiButton
            v-if="desk.abilities.includes('bills')"
            tone="soft"
            icon="receipt"
            :to="row.bill ? `/desk/${id}/bills/${row.bill.id}` : `/desk/${id}/bills/new?booking=${row.id}`"
          >
            {{ $t(row.bill ? 'bill.one' : 'bill.new') }}
          </UiButton>
          <SocialMessageButton
            v-if="row.client && (desk.type === 'vet' || desk.abilities.includes('chat'))"
            :person-id="row.client.id"
            :organization-id="desk.type === 'organization' ? desk.profile_id : undefined"
            :as-place="desk.type === 'organization'"
            :name="row.client.name"
          />
          <UiButton
            v-if="phone"
            tone="line"
            icon="phone"
            :to="`tel:${phone}`"
          >
            {{ $t('common.call') }}
          </UiButton>
        </div>
      </template>
    </UiAsync>
  </ClinicFrame>
</template>
