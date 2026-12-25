<script setup lang="ts">
/** The price of a dollar in Syrian pounds. Every change is kept, and old payments keep the rate they were made with. */
const { t } = useI18n()
const { time, number } = useFormat()
const list = useList(() => adminApi.rates, { client: true, query: () => ({ per_page: 8 }) })
const now = computed(() => list.items.value[0])
const form = useForm({
  to: () => adminApi.setRate,
  initial: () => ({ rate: '', round_to: '5' }),
  required: ['rate', 'round_to'],
  shape: values => ({ rate: Number(values.rate), round_to: Number(values.round_to) }),
})
/** What five dollars become, before anything is saved. */
const example = computed(() => {
  const [rate, step] = [Number(form.values.rate), Number(form.values.round_to)]
  return rate > 0 && step > 0 ? Math.ceil(5 * rate / step) * step : null
})
async function save() {
  if (!await form.submit({ title: t('admin.rate_ask', { n: form.values.rate }), body: t('admin.rate_body'), yes: t('common.yes_save'), icon: 'arrow-left-right', tone: 'amber' })) return
  form.reset()
  await list.refresh()
}
</script>

<template>
  <div class="grid items-start gap-5 lg:grid-cols-2">
    <UiForm
      :form="form"
      @submit="save"
    >
      <p class="rounded-tile bg-brand p-5 text-white">
        <span class="block">{{ $t('admin.rate_now') }}</span>
        <b class="text-3xl tabular-nums">{{ now ? $t('admin.rate_line', { n: number(now.rate, 4) }) : $t('admin.rate_none') }}</b>
      </p>
      <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
        <UiText
          name="rate"
          type="number"
          mode="decimal"
          icon="arrow-left-right"
          :label="$t('admin.rate')"
        />
        <UiText
          name="round_to"
          type="number"
          mode="numeric"
          icon="hash"
          :label="$t('admin.round_to')"
          :hint="$t('admin.round_to_hint')"
        />
      </div>
      <p
        v-if="example"
        class="rounded-tile bg-page p-3 font-bold"
      >
        {{ $t('admin.rate_example', { n: number(example, 2) }) }}
      </p>
      <UiActions
        icon="check"
        :ready="form.ready.value"
        :label="$t('common.save')"
      />
    </UiForm>
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="history"
      :title="$t('admin.rate_none')"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="row in list.items.value"
          :key="row.id"
          icon="history"
          :title="$t('admin.rate_line', { n: number(row.rate, 4) })"
          :sub="row.author ?? $t('admin.system')"
          :when="time(row.created_at)"
        />
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </div>
</template>
