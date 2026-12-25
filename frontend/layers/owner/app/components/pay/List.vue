<script setup lang="ts">
import type { Payment } from '#layers/core/shared/types/billing'

/** Every payment the person made, and where each stands. */
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { date, usd, syp } = useFormat()
const act = useAct()
const list = useList(() => billingApi.payments, { client: true, query: () => ({ per_page: 10 }) })
const amount = (row: Payment) => [row.amount_syp === null ? null : syp(row.amount_syp), usd(row.amount_usd)].filter(Boolean).join(' · ')
const cancel = (row: Payment) => act({
  method: 'post',
  to: billingApi.cancel(row.id),
  ask: { title: t('pay.cancel_ask', { title: row.title }), yes: t('pay.cancel_yes'), icon: 'circle-x', tone: 'red' },
}).then((done) => {
  if (!done) return
  void list.refresh()
  emit('changed')
})
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="receipt"
    :title="$t('pay.none')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :icon="row.kind === 'subscription' ? 'badge-check' : 'printer'"
        :title="row.title"
        :sub="[$t('pay.number', { n: row.number }), row.method, date(row.created_at, 'medium')].join(' · ')"
        :when="amount(row)"
      >
        <template #state>
          <UiTag
            :tone="PAYMENT_STATUS[row.status].tone"
            :icon="PAYMENT_STATUS[row.status].icon"
          >
            {{ $t(`pay.status.${row.status}`) }}
          </UiTag>
          <span
            v-if="row.note"
            class="text-[0.90625rem] text-mute"
          >{{ row.note }}</span>
        </template>
        <UiButton
          v-if="row.status === 'pending'"
          tone="ghost"
          size="sm"
          icon="x"
          class="text-red"
          :label="$t('pay.cancel')"
          @click="cancel(row)"
        />
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
