<script setup lang="ts">
definePageMeta({ needs: 'admin.view' })
const { t } = useI18n()
const { number } = useFormat()
const { data, loading, error, refresh } = useQuery(() => adminApi.overview, { client: true })

const WAITING = [
  ['waiting_organizations', 'building-2', '/admin/reviews'],
  ['waiting_vets', 'stethoscope', '/admin/reviews?tab=vets'],
  ['waiting_payments', 'credit-card', '/admin/payments'],
  ['open_orders', 'printer', '/admin/orders'],
  ['open_reports', 'flag', '/admin/moderation'],
  ['active_alerts', 'siren', '/admin/moderation?tab=alerts'],
] as const
const TOTALS = [['users', 'users'], ['pets', 'paw-print'], ['organizations', 'hospital'], ['vets', 'stethoscope'], ['posts', 'message-circle-heart'], ['bookings', 'calendar-check'], ['stays', 'house-heart'], ['conversations', 'messages-square']] as const

const waiting = computed(() => data.value ? WAITING.map(([key, icon, to]) => ({ icon, to, label: t(`admin.${key}`), value: number(data.value!.waiting[key]), alert: data.value!.waiting[key] > 0 })) : [])
const totals = computed(() => data.value ? TOTALS.map(([key, icon]) => ({ icon, label: t(`admin.total.${key}`), value: number(data.value!.totals[key]) })) : [])
const growth = (key: 'users' | 'pets') => (data.value?.growth ?? []).map(row => ({ on: row.day, value: row[key] }))
const most = computed(() => Math.max(1, ...(data.value?.by_governorate ?? []).map(row => row.total)))

const TABS = [['growth', 'trending-up'], ['map', 'map']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`admin.${key}`) })))
usePageSeo(() => ({ title: t('nav.admin_area'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.overview')"
    icon="layout-dashboard"
  />
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <h2 class="text-xl">
      {{ $t('admin.needs_you') }}
    </h2>
    <UiTotals :totals="waiting" />
    <h2 class="text-xl">
      {{ $t('admin.platform') }}
    </h2>
    <UiTotals :totals="totals.slice(0, 4)" />
    <UiTotals :totals="totals.slice(4)" />
    <UiPanel v-if="data">
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('nav.overview')"
      />
      <div
        v-if="tab === 'growth'"
        class="grid gap-4 md:grid-cols-2"
      >
        <UiTrend
          v-for="key in (['pets', 'users'] as const)"
          :key="key"
          area
          :points="growth(key)"
          :label="$t(`admin.new_${key}`)"
          :format="value => number(value, 0)"
        />
      </div>
      <ul
        v-else-if="data.by_governorate.length"
        class="grid gap-x-10 gap-y-3 md:grid-cols-2"
      >
        <li
          v-for="row in data.by_governorate"
          :key="row.name"
          class="flex items-center gap-3"
        >
          <span class="w-28 shrink-0 truncate font-bold">{{ row.name }}</span>
          <span class="h-4 flex-1 overflow-hidden rounded-md bg-page">
            <span
              class="block h-full rounded-md bg-brand"
              :style="{ width: `${(row.total / most) * 100}%` }"
            />
          </span>
          <b class="w-12 text-end tabular-nums">{{ number(row.total) }}</b>
        </li>
      </ul>
      <UiEmpty
        v-else
        icon="map"
        :title="$t('admin.no_map')"
      />
    </UiPanel>
  </UiAsync>
</template>
