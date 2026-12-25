<script setup lang="ts">
/** One order: the drawing to print, where it goes, and its next step. */
definePageMeta({ needs: 'billing.manage' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { area } = useFormat()
const { data: row, loading, error, refresh } = useQuery(() => adminApi.order(id), { client: true, vital: true })
const tag = useTemplateRef<{ $el: SVGSVGElement }>('tag')
const facts = computed(() => row.value
  ? [
      { label: t('order.receiver'), value: row.value.receiver, icon: 'user' },
      { label: t('order.phone'), value: row.value.phone, icon: 'phone', ltr: true },
      { label: t('order.where'), value: [area(row.value.address), row.value.address.address].filter(Boolean).join(' - '), icon: 'map-pin' },
      { label: t('order.notes'), value: row.value.notes, icon: 'notebook-pen' },
      { label: t('order.tracking'), value: row.value.tracking, icon: 'truck', ltr: true },
    ]
  : [])
const form = useForm({ to: () => adminApi.order(id), initial: () => ({ tracking: '' }), shape: values => ({ ...values, status: row.value?.next_status }) })
async function advance() {
  const next = t(`order.status.${row.value!.next_status}`)
  if (!await form.submit({ title: t('admin.order_ask', { status: next }), body: t('admin.order_body'), yes: t('common.yes_save'), icon: ORDER_STATUS[row.value!.next_status!].icon, tone: 'mint' })) return
  form.reset()
  await refresh()
}
usePageSeo(() => ({ title: t('nav.orders'), hidden: true }))
const { explain } = useToast()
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
      icon="printer"
      back="/admin/orders"
      :title="`${row.product.name} × ${row.quantity}`"
      :sub="row.pet.name"
    >
      <template #actions>
        <UiButton
          v-if="row.payment"
          tone="soft"
          icon="receipt"
          :to="`/admin/payments/${row.payment.id}`"
        >
          {{ $t('admin.the_payment') }}
        </UiButton>
      </template>
      <TagTrack
        v-if="row.status !== 'cancelled'"
        :status="row.status"
      />
      <div class="grid items-start gap-5 md:grid-cols-2">
        <div class="flex flex-col gap-3">
          <div class="grid h-72 place-items-center rounded-tile bg-page p-5">
            <QrTag
              ref="tag"
              :value="row.code_url"
              :look="row.look"
              :name="row.pet.name"
              :icon="row.pet.species.icon"
              :photo="row.pet.photo"
              class="max-h-62 w-full"
            />
          </div>
          <UiButton
            tone="soft"
            icon="download"
            @click="tag && saveTag(tag.$el, `${row.pet.slug}-${row.quantity}`).catch(explain)"
          >
            {{ $t('tag.save') }}
          </UiButton>
        </div>
        <UiFacts :facts="facts" />
      </div>
      <UiForm
        v-if="row.next_status"
        :form="form"
        @submit="advance"
      >
        <UiText
          v-if="row.next_status === 'shipped'"
          name="tracking"
          icon="truck"
          :length="120"
          :label="$t('order.tracking')"
        />
        <UiActions
          tone="mint"
          ready
          :icon="ORDER_STATUS[row.next_status].icon"
          :label="$t('admin.order_next', { status: $t(`order.status.${row.next_status}`) })"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
