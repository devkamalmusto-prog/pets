<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { t } = useI18n()
const TABS = [['owed', 'clock'], ['paid', 'circle-check'], ['all', 'receipt']] as const
const tab = useTab(() => TABS.map(([key]) => key), 'status')
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`bill.list.${key}`) })))
const { filters, query, clear } = useFilters(['q'])
const list = useList(() => deskApi.bills(id), { client: true, query: () => ({ ...query(), status: tab.value === 'all' ? undefined : tab.value, per_page: 15 }) })
</script>

<template>
  <ClinicFrame
    :title="$t('nav.bills')"
    icon="receipt"
  >
    <template #actions>
      <UiButton
        :to="`/desk/${id}/bills/new`"
        icon="plus"
      >
        {{ $t('bill.new') }}
      </UiButton>
    </template>
    <UiPanel>
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('nav.bills')"
      />
      <UiFilters
        :filters="filters"
        :active="0"
        :placeholder="$t('bill.search')"
        @clear="clear"
      />
      <UiAsync
        :loading="list.loading.value"
        :error="list.error.value"
        :empty="list.empty.value"
        icon="receipt"
        :title="$t('booking.none_bills')"
        @retry="list.refresh"
      >
        <BillRows
          desk
          :bills="list.items.value"
          :base="`/desk/${id}/bills`"
        />
        <UiPager :pager="list.pager" />
      </UiAsync>
    </UiPanel>
  </ClinicFrame>
</template>
