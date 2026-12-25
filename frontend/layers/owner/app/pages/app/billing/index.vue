<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { date } = useFormat()
const { data: mine, loading, error, refresh } = useQuery(() => billingApi.mine, { client: true })
const TABS = [['plans', 'badge-percent'], ['payments', 'receipt']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`billing.${key}`) })))
const until = computed(() => mine.value?.paid_until ?? mine.value?.current?.ends_on)
usePageSeo(() => ({ title: t('nav.billing'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.billing')"
    :sub="$t('billing.sub')"
    icon="badge-percent"
  />
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="1"
    @retry="refresh"
  >
    <PetStrip
      v-if="mine?.waiting"
      icon="clock"
      class="bg-brand text-white"
      :title="$t('billing.waiting', { title: mine.waiting.title })"
      :sub="$t('billing.waiting_body')"
    />
    <section
      v-else-if="mine?.current"
      class="flex flex-wrap items-center gap-4 rounded-panel bg-brand p-5 text-white"
    >
      <UiIcon
        name="badge-check"
        :size="60"
        class="text-mint"
      />
      <div class="min-w-48 flex-1">
        <p>{{ $t('billing.now') }}</p>
        <b class="text-2xl">{{ mine.current.name }}</b>
        <p class="text-white/85">
          {{ mine.current.pet_limit === null ? $t('price.any_pets') : $t('price.pets', { n: mine.current.pet_limit }, mine.current.pet_limit) }}
        </p>
      </div>
      <p
        v-if="until"
        class="text-end"
      >
        <span class="block text-sm text-white/85">{{ $t('billing.until') }}</span>
        <b class="text-xl">{{ date(until) }}</b>
      </p>
    </section>
  </UiAsync>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.billing')"
    />
    <PricePlans
      v-if="tab === 'plans'"
      member
      :current="mine?.current?.plan_id"
      :to="plan => `/app/billing/${plan.id}`"
    />
    <PayList
      v-else
      @changed="refresh"
    />
  </UiPanel>
</template>
