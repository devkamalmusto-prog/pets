<script setup lang="ts">
/** Paying for a plan. An administrator confirms it, and the plan starts. */
definePageMeta({ needs: 'account' })
const planId = String(useRoute().params.plan)
const { t } = useI18n()
const { data: plans, loading, error, refresh } = useQuery(() => openApi.plans, { client: true })
const plan = computed(() => plans.value?.find(one => one.id === planId && !one.is_free))
const leave = useLeave()
const form = useForm({
  to: () => billingApi.subscribe,
  initial: () => ({ method_id: null as string | null, reference: '', receipt_id: null as string | null }),
  required: ['method_id'],
  shape: values => ({ ...values, plan_id: planId }),
})
async function pay() {
  const answer = await form.submit({ title: t('pay.ask', { title: plan.value!.name }), body: t('pay.ask_body'), yes: t('pay.yes'), icon: 'credit-card', tone: 'mint' })
  if (answer) await leave('/app/billing?tab=payments')
}
usePageSeo(() => ({ title: t('pay.title'), hidden: true }))
</script>

<template>
  <UiSheet
    bare
    wide
    back="/app/billing"
    icon="credit-card"
    :title="$t('pay.title')"
    :sub="plan?.name"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      :empty="!plan"
      icon="badge-percent"
      :title="$t('price.none')"
      @retry="refresh"
    >
      <div
        v-if="plan"
        class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)]"
      >
        <section class="flex flex-col gap-4 rounded-panel bg-brand p-5 text-white md:p-6">
          <h2 class="text-2xl">
            {{ plan.name }}
          </h2>
          <PriceTag
            size="lg"
            :price="plan.price"
          />
          <ul class="flex flex-col gap-2">
            <li
              v-for="feature in plan.features"
              :key="feature"
              class="flex items-start gap-2"
            >
              <UiIcon
                name="circle-check"
                class="mt-0.5 text-mint"
              />{{ feature }}
            </li>
          </ul>
        </section>
        <UiPanel>
          <UiForm
            :form="form"
            @submit="pay"
          >
            <PayFields
              :price="plan.price"
              :require="form.require"
            />
            <UiActions
              icon="credit-card"
              :ready="form.ready.value"
              :busy="form.busy.value"
              :label="$t('pay.send')"
            />
          </UiForm>
        </UiPanel>
      </div>
    </UiAsync>
  </UiSheet>
</template>
