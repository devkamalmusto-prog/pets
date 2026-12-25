<script setup lang="ts">
import type { Bill } from '#layers/core/shared/types/clinic'

/** The bill as it is printed: who, what, how much, and what was paid. */
const props = defineProps<{ bill: Bill }>()
const { date, syp, number } = useFormat()
const sum = computed(() => props.bill.lines.reduce((total, line) => total + line.quantity * line.price, 0))
</script>

<template>
  <div class="flex flex-col gap-4">
    <header class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <b class="block text-xl">{{ bill.practice?.name }}</b>
        <span
          v-if="bill.practice?.phone"
          class="text-mute"
          dir="ltr"
        >{{ bill.practice.phone }}</span>
      </div>
      <div class="text-end">
        <b class="block text-xl tabular-nums">{{ $t('bill.number', { n: bill.number }) }}</b>
        <span class="text-mute">{{ date(bill.issued_on) }}</span>
      </div>
    </header>
    <UiFacts
      :facts="[
        { label: $t('bill.client'), value: bill.client_name, icon: 'user' },
        { label: $t('booking.pet'), value: bill.pet?.name, icon: 'paw-print' },
      ]"
    />
    <div class="overflow-x-auto rounded-tile line-inset">
      <table class="w-full text-start">
        <thead class="bg-page text-[0.9375rem] text-mute">
          <tr>
            <th class="p-3 text-start font-bold">
              {{ $t('bill.line') }}
            </th>
            <th class="p-3 text-center font-bold">
              {{ $t('bill.quantity') }}
            </th>
            <th class="p-3 text-end font-bold">
              {{ $t('bill.sum') }}
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line">
          <tr
            v-for="(line, index) in bill.lines"
            :key="index"
          >
            <td class="p-3 font-bold">
              {{ line.title }}
            </td>
            <td class="p-3 text-center tabular-nums">
              {{ number(line.quantity) }}
            </td>
            <td class="whitespace-nowrap p-3 text-end tabular-nums">
              {{ syp(line.quantity * line.price) }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <dl class="ms-auto flex w-full max-w-sm flex-col gap-1.5 [&>div]:flex [&>div]:justify-between [&>div]:gap-4 [&_dd]:tabular-nums">
      <div v-if="bill.discount">
        <dt>{{ $t('bill.before') }}</dt>
        <dd>{{ syp(sum) }}</dd>
      </div>
      <div v-if="bill.discount">
        <dt>{{ $t('bill.discount') }}</dt>
        <dd>−{{ syp(bill.discount) }}</dd>
      </div>
      <div class="text-xl font-extrabold">
        <dt>{{ $t('bill.total') }}</dt>
        <dd>{{ syp(bill.total) }}</dd>
      </div>
      <div class="text-mint-ink">
        <dt>{{ $t('bill.paid') }}</dt>
        <dd>{{ syp(bill.paid) }}</dd>
      </div>
      <div
        v-if="bill.state !== 'void' && bill.total > bill.paid"
        class="font-bold text-amber-ink"
      >
        <dt>{{ $t('bill.left') }}</dt>
        <dd>{{ syp(bill.total - bill.paid) }}</dd>
      </div>
    </dl>
    <p
      v-if="bill.notes"
      dir="auto"
      class="rounded-2xl bg-page p-3"
    >
      {{ bill.notes }}
    </p>
    <section
      v-if="bill.receipts?.length"
      class="flex flex-col gap-1"
    >
      <h2 class="text-lg">
        {{ $t('bill.receipts') }}
      </h2>
      <UiRows>
        <UiRow
          v-for="row in bill.receipts"
          :key="row.id"
          tone="mint"
          :icon="PAY_METHODS[row.method]"
          :title="syp(row.amount)"
          :sub="$t(`bill.method.${row.method}`)"
          :when="date(row.received_on)"
        />
      </UiRows>
    </section>
  </div>
</template>
