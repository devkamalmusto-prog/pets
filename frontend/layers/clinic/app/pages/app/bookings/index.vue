<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const TABS = [['coming', 'calendar-check'], ['past', 'history'], ['bills', 'receipt']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`booking.${key}`) })))
const bookings = useList(() => bookingApi.all, { client: true, when: () => tab.value !== 'bills', query: () => ({ status: tab.value === 'past' ? 'past' : undefined, per_page: 12 }) })
const bills = useList(() => bookingApi.bills, { client: true, when: () => tab.value === 'bills', query: () => ({ per_page: 12 }) })
const list = computed(() => tab.value === 'bills' ? bills : bookings)
usePageSeo(() => ({ title: t('nav.bookings'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.bookings')"
    :sub="$t('booking.sub')"
    icon="calendar-check"
  >
    <UiButton
      to="/directory?bookable=1"
      icon="calendar-plus"
    >
      {{ $t('booking.book') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.bookings')"
    />
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      :icon="tab === 'bills' ? 'receipt' : 'calendar-check'"
      :title="$t(`booking.none_${tab}`)"
      :body="tab === 'coming' ? $t('booking.none_coming_body') : undefined"
      @retry="list.refresh"
    >
      <BillRows
        v-if="tab === 'bills'"
        :bills="bills.items.value"
        base="/app/bills"
      />
      <UiRows v-else>
        <BookingRow
          v-for="row in bookings.items.value"
          :key="row.id"
          :booking="row"
          :to="`/app/bookings/${row.id}`"
        />
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
