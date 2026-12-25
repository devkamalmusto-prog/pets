<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { day, clock, syp, area, due } = useFormat()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => bookingApi.one(id), { client: true, vital: true })
const canChange = computed(() => !!row.value && ['requested', 'confirmed'].includes(row.value.status))
const facts = computed(() => row.value
  ? [
      { label: t('booking.when'), value: `${day(row.value.starts_at)} · ${clock(row.value.starts_at)}`, icon: 'calendar-clock' },
      { label: t('booking.service'), value: row.value.title, icon: row.value.icon },
      { label: t('booking.pet'), value: row.value.pet?.name, icon: row.value.pet?.species.icon ?? 'paw-print' },
      { label: t('booking.doctor'), value: row.value.doctor?.person.name, icon: 'stethoscope' },
      { label: t('booking.price'), value: row.value.price_syp === null ? null : syp(row.value.price_syp), icon: 'banknote' },
      { label: t('profile.area'), value: [area(row.value.practice?.address), row.value.practice?.address?.address].filter(Boolean).join(' · '), icon: 'map-pin' },
      { label: t('booking.notes'), value: row.value.notes, icon: 'notebook-pen' },
      { label: t('booking.reply'), value: row.value.reply, icon: 'reply' },
    ]
  : [])
const cancel = () => act({ method: 'post', to: bookingApi.cancel(id), ask: { title: t('booking.cancel_ask'), body: t('booking.cancel_body'), yes: t('booking.cancel'), icon: 'ban', tone: 'red' } }).then(done => done && refresh())
usePageSeo(() => ({ title: t('booking.one'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      :title="row.practice?.name ?? $t('booking.one')"
      :sub="canChange ? due(row.days_left) : undefined"
      icon="calendar-check"
      back="/app/bookings"
      bare
    >
      <template #actions>
        <BookingState :status="row.status" />
      </template>
      <UiPanel>
        <UiFacts :facts="facts" />
        <div class="flex flex-wrap gap-2">
          <UiButton
            v-if="canChange"
            icon="calendar-clock"
            :to="`/app/bookings/move/${row.id}`"
          >
            {{ $t('booking.move') }}
          </UiButton>
          <UiButton
            v-if="row.practice?.phone"
            :to="`tel:${row.practice.phone}`"
            tone="soft"
            icon="phone"
          >
            {{ $t('common.call') }}
          </UiButton>
          <SocialMessageButton
            v-if="row.practice"
            :name="row.practice.name"
            :organization-id="row.practice.type === 'organization' ? row.practice.profile_id : undefined"
            :person-id="row.practice.type === 'vet' ? row.doctor?.person.id : undefined"
          />
          <UiButton
            v-if="row.practice"
            :to="row.practice.link"
            tone="line"
            :icon="row.practice.icon"
          >
            {{ $t('booking.place') }}
          </UiButton>
          <UiButton
            v-if="row.bill"
            :to="`/app/bills/${row.bill.id}`"
            tone="line"
            icon="receipt"
          >
            {{ $t('bill.one') }}
          </UiButton>
          <UiButton
            v-if="canChange"
            tone="ghost"
            icon="ban"
            class="text-red"
            @click="cancel"
          >
            {{ $t('booking.cancel') }}
          </UiButton>
        </div>
      </UiPanel>
      <UiPanel
        v-if="row.status === 'done'"
        :title="$t('booking.rate')"
        icon="star"
      >
        <RatingForm
          :to="bookingApi.rate(row.id)"
          :mine="row.my_rating"
          :name="row.practice?.name ?? ''"
          @saved="refresh"
        />
      </UiPanel>
    </UiSheet>
  </UiAsync>
</template>
