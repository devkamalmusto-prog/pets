<script setup lang="ts">
import type { PayMethod } from '#layers/core/shared/types/clinic'

definePageMeta({ needs: 'account' })
const { desk: id, bill } = useRoute().params as { desk: string, bill: string }
const { t } = useI18n()
const { syp } = useFormat()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => deskApi.bill(id, bill), { client: true, vital: true })
const left = computed(() => row.value ? row.value.total - row.value.paid : 0)
const form = useForm({ to: () => deskApi.take(id, bill), initial: () => ({ amount: null as number | null, method: 'cash' as PayMethod }), required: ['amount', 'method'] })
watch(left, now => form.values.amount = now || null, { immediate: true })
async function take() {
  if (await form.submit({ title: t('bill.take_ask', { amount: syp(Number(form.values.amount)) }), yes: t('bill.take_yes'), icon: 'hand-coins', tone: 'mint' })) await refresh()
}
const cancel = () => act({ method: 'post', to: deskApi.void(id, bill), ask: { title: t('bill.void_ask'), body: t('bill.void_body'), yes: t('bill.void'), icon: 'ban', tone: 'red' } }).then(done => done && refresh())
const print = () => window.print()
</script>

<template>
  <ClinicFrame
    task
    wide
    :title="$t('bill.one')"
    icon="receipt"
    :back="`/desk/${id}/bills`"
  >
    <template #actions>
      <span
        v-if="row"
        class="no-print flex flex-wrap items-center gap-2"
      >
        <BillState :state="row.state" />
        <UiButton
          v-if="row.state !== 'void' && !row.paid"
          tone="soft"
          icon="pencil"
          :label="$t('common.edit')"
          :to="`/desk/${id}/bills/${row.id}/edit`"
        />
        <UiButton
          tone="soft"
          icon="printer"
          :label="$t('common.print')"
          @click="print"
        />
        <UiButton
          v-if="row.state !== 'void' && !row.paid"
          tone="ghost"
          icon="ban"
          class="text-red"
          :label="$t('bill.void')"
          @click="cancel"
        />
      </span>
    </template>
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <template v-if="row">
        <BillPaper :bill="row" />
        <UiForm
          v-if="row.state !== 'void' && left > 0"
          :form="form"
          class="no-print rounded-tile bg-page p-4"
          @submit="take"
        >
          <h2 class="text-lg">
            {{ $t('bill.take') }}
          </h2>
          <UiChoice
            name="method"
            small
            :columns="3"
            :choices="choicesOf(PAY_METHODS, method => $t(`bill.method.${method}`))"
          />
          <UiText
            name="amount"
            type="number"
            mode="numeric"
            icon="banknote"
            :label="$t('bill.amount')"
          />
          <UiActions
            tone="mint"
            icon="hand-coins"
            :ready="form.ready.value"
            :label="$t('bill.take_yes')"
          />
        </UiForm>
      </template>
    </UiAsync>
  </ClinicFrame>
</template>
