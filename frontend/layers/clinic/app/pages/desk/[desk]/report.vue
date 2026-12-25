<script setup lang="ts">
import type { BookingStatus, PayMethod } from '#layers/core/shared/types/clinic'

definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { t, locale } = useI18n()
const { number, syp } = useFormat()
const { filters } = useFilters(['month'])
const month = computed(() => filters.month || dayFrom().slice(0, 7))
const { data, loading, error, refresh } = useQuery(() => deskApi.report(id), { client: true, query: () => ({ month: month.value }) })
const name = computed(() => new Intl.DateTimeFormat(locale.value === 'ar' ? 'ar-SY-u-nu-latn' : 'en-GB', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${month.value}-15T00:00:00Z`)))
function go(by: number) {
  const next = new Date(`${month.value}-15T00:00:00Z`)
  next.setUTCMonth(next.getUTCMonth() + by)
  const to = next.toISOString().slice(0, 7)
  filters.month = to === dayFrom().slice(0, 7) ? '' : to
}
const all = computed(() => Object.values(data.value?.bookings ?? {}).reduce((sum, n) => sum + n, 0))
const totals = computed(() => data.value
  ? [
      { icon: 'hand-coins', label: t('report.received'), value: syp(data.value.received) },
      { icon: 'receipt', label: t('report.billed'), value: syp(data.value.billed) },
      { icon: 'clock', label: t('report.owed'), value: syp(data.value.owed), to: `/desk/${id}/bills`, alert: data.value.owed > 0 },
      { icon: 'users', label: t('report.clients'), value: number(data.value.clients) },
    ]
  : [])
const days = computed(() => Object.entries(data.value?.by_day ?? {}).map(([on, value]) => ({ on, value })))
const part = (n: number, of: number) => `${of ? Math.round(n / of * 100) : 0}%`
</script>

<template>
  <ClinicFrame
    :title="$t('nav.report')"
    icon="chart-column"
  >
    <div class="flex items-center gap-2 self-center">
      <UiButton
        tone="soft"
        icon="chevron-right"
        class="ltr:[&_svg]:rotate-180"
        :label="$t('common.previous')"
        @click="go(-1)"
      />
      <h2
        class="min-w-44 text-center text-xl"
        aria-live="polite"
      >
        {{ name }}
      </h2>
      <UiButton
        tone="soft"
        icon="chevron-left"
        class="ltr:[&_svg]:rotate-180"
        :label="$t('common.next')"
        :disabled="month >= dayFrom().slice(0, 7)"
        @click="go(1)"
      />
    </div>
    <UiAsync
      :loading="loading"
      :error="error"
      :rows="4"
      @retry="refresh"
    >
      <template v-if="data">
        <UiTotals :totals="totals" />
        <div class="grid gap-4 md:grid-cols-2 md:gap-5">
          <UiPanel
            :title="$t('report.money')"
            icon="trending-up"
          >
            <UiTrend
              v-if="days.length"
              area
              :points="days"
              :label="$t('report.by_day')"
              :format="syp"
            />
            <UiEmpty
              v-else
              icon="hand-coins"
              :title="$t('report.no_money')"
            />
            <UiRows v-if="data.received">
              <UiRow
                v-for="(amount, method) in data.by_method"
                :key="method"
                :icon="PAY_METHODS[method as PayMethod]"
                tone="mint"
                :title="$t(`bill.method.${method}`)"
                :sub="part(amount ?? 0, data.received)"
                :when="syp(amount ?? 0)"
              />
            </UiRows>
          </UiPanel>
          <UiPanel
            :title="$t('report.visits')"
            icon="calendar-check"
          >
            <UiEmpty
              v-if="!all"
              icon="calendar-days"
              :title="$t('report.no_visits')"
            />
            <template v-else>
              <UiRows>
                <UiRow
                  v-for="(n, status) in data.bookings"
                  :key="status"
                  :icon="BOOKING_STATUS[status as BookingStatus].icon"
                  :title="$t(`booking.status.${status}`)"
                  :sub="part(n ?? 0, all)"
                  :when="number(n ?? 0)"
                />
              </UiRows>
              <section class="flex flex-col gap-2 rounded-tile bg-page p-4">
                <h3 class="text-lg">
                  {{ $t('report.top') }}
                </h3>
                <p
                  v-for="row in data.top"
                  :key="row.title"
                  class="flex justify-between gap-3"
                >
                  <span class="truncate">{{ row.title }}</span>
                  <b class="tabular-nums">{{ number(row.n) }}</b>
                </p>
              </section>
            </template>
          </UiPanel>
        </div>
      </template>
    </UiAsync>
  </ClinicFrame>
</template>
