<script setup lang="ts">
/** One payment: who paid, how, and whether the money arrived. */
definePageMeta({ needs: 'billing.manage' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { usd, syp, time, number } = useFormat()
const { data: row, loading, error, refresh } = useQuery(() => adminApi.payment(id), { client: true, vital: true })
const facts = computed(() => row.value
  ? [
      { label: t('admin.buyer'), value: row.value.buyer?.name, icon: 'user' },
      { label: t('admin.phone'), value: row.value.buyer?.phone, icon: 'phone', ltr: true },
      { label: t('admin.email'), value: row.value.buyer?.email, icon: 'mail', ltr: true },
      { label: t('pay.method'), value: row.value.method, icon: 'credit-card' },
      { label: t('pay.reference'), value: row.value.reference, icon: 'hash', ltr: true },
      { label: t('admin.rate'), value: row.value.rate ? number(row.value.rate, 4) : null, icon: 'arrow-left-right' },
      { label: t('admin.sent_at'), value: time(row.value.created_at), icon: 'clock' },
      { label: t('admin.decided_at'), value: row.value.decided_at ? time(row.value.decided_at) : null, icon: 'circle-check' },
      { label: t('admin.note'), value: row.value.note, icon: 'notebook-pen' },
    ]
  : [])

const form = useForm({ to: () => adminApi.payment(id), initial: () => ({ decision: 'confirmed', note: '' }), required: ['decision'] })
const leave = useLeave()
async function decide(decision: 'confirmed' | 'rejected') {
  form.change('decision', decision)
  const good = decision === 'confirmed'
  if (await form.submit({ title: t(good ? 'admin.pay_confirm' : 'admin.pay_reject', { name: row.value?.buyer?.name }), body: t(good ? 'admin.pay_confirm_body' : 'admin.pay_reject_body'), yes: t(good ? 'admin.pay_yes' : 'admin.reject_yes'), icon: good ? 'badge-check' : 'circle-x', tone: good ? 'mint' : 'red' })) await leave('/admin/payments')
}
usePageSeo(() => ({ title: t('nav.payments'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      wide
      icon="receipt"
      back="/admin/payments"
      :title="row.title"
      :sub="$t('pay.number', { n: row.number })"
    >
      <template #actions>
        <UiTag
          :tone="PAYMENT_STATUS[row.status].tone"
          :icon="PAYMENT_STATUS[row.status].icon"
        >
          {{ $t(`pay.status.${row.status}`) }}
        </UiTag>
      </template>
      <p class="flex flex-wrap items-baseline gap-x-4 gap-y-1 rounded-tile bg-well p-4 text-brand">
        <b class="text-3xl tabular-nums">{{ row.amount_syp === null ? usd(row.amount_usd) : syp(row.amount_syp) }}</b>
        <span v-if="row.amount_syp !== null">{{ usd(row.amount_usd) }}</span>
        <s
          v-if="row.list_usd > row.amount_usd"
          class="opacity-70"
        >{{ usd(row.list_usd) }}</s>
      </p>
      <UiFacts :facts="facts" />
      <UiPaper
        :file="row.receipt"
        :label="$t('pay.receipt')"
        :none="$t('admin.no_receipt')"
      />
      <UiForm
        v-if="row.status === 'pending'"
        :form="form"
      >
        <UiArea
          name="note"
          :rows="2"
          :length="300"
          :label="$t('admin.note')"
          :placeholder="$t('admin.pay_note_hint')"
        />
        <div class="grid grid-cols-2 gap-2">
          <UiButton
            tone="mint"
            size="lg"
            icon="badge-check"
            @click="decide('confirmed')"
          >
            {{ $t('admin.pay_yes') }}
          </UiButton>
          <UiButton
            tone="line"
            size="lg"
            icon="circle-x"
            class="text-red"
            :disabled="!form.values.note.trim()"
            @click="decide('rejected')"
          >
            {{ $t('admin.reject') }}
          </UiButton>
        </div>
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
