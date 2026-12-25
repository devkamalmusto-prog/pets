<script setup lang="ts">
import type { Bill, BillLine, Booking } from '#layers/core/shared/types/clinic'

/** A bill line by line. The services of the desk fill a line with one choice. */
const props = defineProps<{ desk: string, bill?: Bill | null, booking?: Booking | null }>()
const emit = defineEmits<{ saved: [bill: Bill] }>()
const { t } = useI18n()
const { syp } = useFormat()
const offers = useQuery(() => deskApi.offers(props.desk), { client: true, query: () => ({ per_page: 50 }) })
const blank = (): BillLine => ({ title: '', quantity: 1, price: 0 })
const form = useForm({
  to: () => props.bill ? deskApi.bill(props.desk, props.bill.id) : deskApi.open(props.desk),
  method: props.bill ? 'put' : 'post',
  initial: () => ({
    booking_id: props.booking?.id ?? null,
    client_name: props.bill?.client_name ?? props.booking?.client?.name ?? props.booking?.guest?.name ?? '',
    lines: props.bill?.lines.map(line => ({ ...line })) ?? [props.booking ? { title: props.booking.title, quantity: 1, price: props.booking.price_syp ?? 0 } : blank()],
    discount: props.bill?.discount ?? null as number | null,
    notes: props.bill?.notes ?? '',
  }),
  required: ['client_name', 'lines'],
})
const { values } = form
const edit = (at: number, part: Partial<BillLine>) => form.change('lines', values.lines.map((line, index) => index === at ? { ...line, ...part } : line))
const whole = (value: unknown) => Math.max(0, Number.parseInt(String(value ?? '')) || 0)
const total = computed(() => Math.max(0, values.lines.reduce((sum, line) => sum + line.quantity * line.price, 0) - whole(values.discount)))
const named = computed(() => values.lines.length > 0 && values.lines.every(line => line.title.trim() && line.quantity > 0))

/** The last empty line takes the service, or a new one does. */
function add(id: unknown) {
  const offer = offers.data.value?.find(row => row.id === id)
  if (!offer) return
  const kept = values.lines.filter(line => line.title.trim())
  form.change('lines', [...kept, { title: offer.name, quantity: 1, price: offer.price_syp ?? 0 }])
}
async function save() {
  const answer = await form.submit({ title: t(props.bill ? 'bill.change_ask' : 'bill.new_ask'), body: `${values.client_name} · ${syp(total.value)}`, yes: t('common.yes_save'), icon: 'receipt' })
  if (answer) emit('saved', answer.data as Bill)
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="client_name"
        icon="user"
        :length="80"
        :label="$t('bill.client')"
      />
      <UiSelect
        v-if="offers.data.value?.length"
        :model-value="null"
        icon="list-checks"
        :label="$t('bill.add_service')"
        :placeholder="$t('bill.add_service_hint')"
        :options="offers.data.value.filter(row => row.is_active).map(row => ({ value: row.id, label: row.price_syp === null ? row.name : `${row.name} · ${syp(row.price_syp)}`, icon: row.icon }))"
        @update:model-value="add"
      />
    </div>
    <fieldset class="flex flex-col gap-2">
      <legend class="mb-1.5 font-bold">
        {{ $t('bill.lines') }}
      </legend>
      <div
        v-for="(line, index) in values.lines"
        :key="index"
        class="flex items-start gap-1.5 rounded-2xl bg-page p-2.5"
      >
        <div class="grid min-w-0 flex-1 gap-2 md:grid-cols-[1fr_7rem_11rem]">
          <UiText
            :model-value="line.title"
            icon="pencil"
            :length="120"
            :placeholder="$t('bill.line')"
            @update:model-value="edit(index, { title: String($event ?? '') })"
          />
          <UiText
            :model-value="line.quantity"
            type="number"
            mode="numeric"
            icon="hash"
            :placeholder="$t('bill.quantity')"
            @update:model-value="edit(index, { quantity: whole($event) })"
          />
          <UiText
            :model-value="line.price || ''"
            type="number"
            mode="numeric"
            icon="banknote"
            :placeholder="$t('bill.price')"
            @update:model-value="edit(index, { price: whole($event) })"
          />
        </div>
        <UiButton
          v-if="values.lines.length > 1"
          tone="ghost"
          icon="trash-2"
          class="text-red"
          :label="$t('common.delete')"
          @click="form.change('lines', values.lines.filter((_, at) => at !== index))"
        />
      </div>
      <UiButton
        v-if="values.lines.length < 30"
        tone="soft"
        size="sm"
        icon="plus"
        class="self-start"
        @click="form.change('lines', [...values.lines, blank()])"
      >
        {{ $t('bill.add_line') }}
      </UiButton>
    </fieldset>
    <div class="grid items-start gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="discount"
        type="number"
        mode="numeric"
        icon="badge-percent"
        :label="$t('bill.discount')"
      />
      <UiText
        name="notes"
        icon="notebook-pen"
        :length="300"
        :label="$t('booking.notes')"
      />
    </div>
    <p class="flex items-center justify-between rounded-2xl bg-well px-4 py-3 text-xl font-extrabold">
      {{ $t('bill.total') }} <span class="tabular-nums">{{ syp(total) }}</span>
    </p>
    <UiActions
      icon="check"
      :ready="form.ready.value && named"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
