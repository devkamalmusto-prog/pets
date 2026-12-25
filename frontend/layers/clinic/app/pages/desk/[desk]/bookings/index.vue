<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { t } = useI18n()
const TABS = [['coming', 'calendar-check'], ['requested', 'clock'], ['past', 'history'], ['missed', 'user-minus']] as const
const tab = useTab(() => TABS.map(([key]) => key), 'status')
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`desk.list.${key}`) })))
const { filters, query, clear } = useFilters(['q'])
const list = useList(() => deskApi.bookings(id), { client: true, query: () => ({ ...query(), status: tab.value, per_page: 15 }) })
</script>

<template>
  <ClinicFrame
    :title="$t('nav.bookings')"
    icon="calendar-days"
  >
    <template #actions>
      <UiButton
        :to="`/desk/${id}/bookings/new`"
        icon="calendar-plus"
      >
        {{ $t('desk.write') }}
      </UiButton>
    </template>
    <UiPanel>
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('nav.bookings')"
      />
      <UiFilters
        :filters="filters"
        :active="0"
        :placeholder="$t('desk.search_booking')"
        @clear="clear"
      />
      <UiAsync
        :loading="list.loading.value"
        :error="list.error.value"
        :empty="list.empty.value"
        icon="calendar-days"
        :title="$t(`desk.none_${tab}`)"
        @retry="list.refresh"
      >
        <UiRows>
          <BookingRow
            v-for="row in list.items.value"
            :key="row.id"
            desk
            :booking="row"
            :to="`/desk/${id}/bookings/${row.id}`"
          >
            <BookingSteps
              :booking="row"
              small
              @changed="list.refresh"
            />
          </BookingRow>
        </UiRows>
        <UiPager :pager="list.pager" />
      </UiAsync>
    </UiPanel>
  </ClinicFrame>
</template>
