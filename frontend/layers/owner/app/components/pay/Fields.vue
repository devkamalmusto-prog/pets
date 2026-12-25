<script setup lang="ts">
import type { Price } from '#layers/core/shared/types/billing'

/** How it is paid. The same three fields end every purchase, inside its form. */
const props = defineProps<{ price: Price, quantity?: number, require: (name: string, on: boolean) => void }>()
const form = inject(FORM)!
const { usd, syp } = useFormat()
const { options: methods, loading } = useOptions(() => 'payment_methods')
const count = computed(() => props.quantity ?? 1)
const chosen = computed(() => methods.value.find(row => row.value === form.values.method_id))
const choices = computed(() => methods.value.map(row => ({ value: row.value, label: row.label, icon: row.icon ?? 'credit-card' })))
watch(chosen, now => props.require('reference', !!now?.needs_reference))
</script>

<template>
  <UiAsync
    :loading="loading"
    :empty="methods.length === 0"
    icon="credit-card"
    :title="$t('pay.no_methods')"
    :body="$t('pay.no_methods_body')"
  >
    <dl class="flex flex-wrap items-end justify-between gap-3 rounded-tile bg-well p-4 text-brand">
      <div>
        <dt class="text-[0.9375rem]">
          {{ $t('pay.total') }}
        </dt>
        <dd class="text-3xl font-extrabold tabular-nums">
          {{ price.syp === null ? usd(price.usd * count) : syp(price.syp * count) }}
        </dd>
      </div>
      <dd
        v-if="price.syp !== null"
        class="text-lg font-bold tabular-nums"
      >
        {{ usd(price.usd * count) }}
      </dd>
    </dl>
    <UiChoice
      name="method_id"
      :columns="2"
      :wide="4"
      :label="$t('pay.method')"
      :choices="choices"
    />
    <p
      v-if="chosen?.instructions"
      class="flex items-start gap-3 rounded-tile bg-page p-4"
    >
      <UiIcon
        :name="chosen.icon ?? 'credit-card'"
        :size="32"
        class="text-brand"
      />
      <span
        dir="auto"
        class="whitespace-pre-line"
      >{{ chosen.instructions }}</span>
    </p>
    <div
      v-if="chosen"
      class="grid items-start gap-x-4 gap-y-1.5 md:grid-cols-2"
    >
      <UiText
        name="reference"
        icon="hash"
        ltr
        :length="80"
        :label="$t('pay.reference')"
        :hint="$t('pay.reference_hint')"
      />
      <UiPhoto
        name="receipt_id"
        collection="receipt"
        icon="receipt"
        :label="$t('pay.receipt')"
      />
    </div>
  </UiAsync>
</template>
