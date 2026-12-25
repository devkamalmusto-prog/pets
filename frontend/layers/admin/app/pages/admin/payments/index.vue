<script setup lang="ts">
import type { Payment, PaymentStatus } from '#layers/core/shared/types/billing'

/** Everything paid on the platform, and the exchange rate the prices follow. */
definePageMeta({ needs: 'billing.manage' })
const { t } = useI18n()
const { usd, syp, ago } = useFormat()
const TABS = [['payments', 'receipt'], ['rates', 'arrow-left-right']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`admin.${key}`) })))
const status = ref<string | null>('pending')
const term = ref('')
const list = useList(() => adminApi.payments, { client: true, query: () => ({ status: status.value, q: term.value, per_page: 12 }) })
const looks = computed(() => choicesOf(PAYMENT_STATUS, (key: PaymentStatus) => t(`pay.status.${key}`)))
const amount = (row: Payment) => [row.amount_syp === null ? null : syp(row.amount_syp), usd(row.amount_usd)].filter(Boolean).join(' · ')
usePageSeo(() => ({ title: t('nav.payments'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.payments')"
    icon="credit-card"
  >
    <UiButton
      to="/admin/lists?list=plans"
      tone="soft"
      icon="badge-percent"
    >
      {{ $t('admin.list.plans') }}
    </UiButton>
    <UiButton
      to="/admin/lists?list=payment_methods"
      tone="soft"
      icon="credit-card"
    >
      {{ $t('admin.list.payment_methods') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.payments')"
    />
    <AdminRates v-if="tab === 'rates'" />
    <template v-else>
      <AdminSearch
        v-model:term="term"
        v-model:status="status"
        :choices="looks"
        :label="$t('admin.status')"
      />
      <UiAsync
        :loading="list.loading.value"
        :error="list.error.value"
        :empty="list.empty.value"
        icon="receipt"
        :title="$t(status === 'pending' ? 'admin.no_payments' : 'common.nothing')"
        @retry="list.refresh"
      >
        <UiRows>
          <UiRow
            v-for="row in list.items.value"
            :key="row.id"
            :icon="row.kind === 'subscription' ? 'badge-check' : 'printer'"
            :title="`${row.buyer?.name}: ${row.title}`"
            :sub="[$t('pay.number', { n: row.number }), row.method, ago(row.created_at)].join(' · ')"
            :when="amount(row)"
            :to="`/admin/payments/${row.id}`"
          >
            <template #state>
              <UiTag
                :tone="PAYMENT_STATUS[row.status].tone"
                :icon="PAYMENT_STATUS[row.status].icon"
              >
                {{ $t(`pay.status.${row.status}`) }}
              </UiTag>
            </template>
            <UiButton
              size="sm"
              :tone="row.status === 'pending' ? 'brand' : 'soft'"
              :to="`/admin/payments/${row.id}`"
            >
              {{ $t(row.status === 'pending' ? 'admin.review' : 'common.open') }}
            </UiButton>
          </UiRow>
        </UiRows>
        <UiPager :pager="list.pager" />
      </UiAsync>
    </template>
  </UiPanel>
</template>
