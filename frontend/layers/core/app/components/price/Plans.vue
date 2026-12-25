<script setup lang="ts">
import type { Plan } from '#layers/core/shared/types/billing'

/** The plans side by side, the same on the landing page, the price page and in the account. */
const props = defineProps<{
  /** The plan the person has now. */
  current?: string | null
  /** Where choosing a plan leads. */
  to: (plan: Plan) => string
  /** The free plan starts by itself, so members do not choose it. */
  member?: boolean
}>()
const { t } = useI18n()
const { data, loading, error, refresh } = useQuery(() => openApi.plans, { same: true })
const plans = computed(() => (data.value ?? []).filter(plan => !props.member || !plan.is_free))

const size = (plan: Plan) => plan.pet_limit === null ? t('price.any_pets') : t('price.pets', { n: plan.pet_limit }, plan.pet_limit)
const per = (plan: Plan) => plan.months === 1 ? t('price.month') : plan.months === 12 ? t('price.year') : t('price.months', { n: plan.months }, plan.months)
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :empty="plans.length === 0"
    icon="badge-percent"
    :title="$t('price.none')"
    tall
    @retry="refresh"
  >
    <!-- Side by side on a desk, one swipe apart on a phone. -->
    <ul class="no-bar flex items-stretch gap-3 max-md:-mx-4 max-md:snap-x max-md:snap-mandatory max-md:overflow-x-auto max-md:px-4 md:grid md:grid-cols-[repeat(auto-fit,minmax(230px,1fr))] md:gap-4">
      <li
        v-for="plan in plans"
        :key="plan.id"
        class="relative flex flex-col gap-4 rounded-panel p-5 max-md:w-[78%] max-md:shrink-0 max-md:snap-center md:p-6"
        :class="plan.is_featured ? 'bg-brand text-white' : 'bg-card line-inset'"
      >
        <header class="flex items-start justify-between gap-2">
          <div>
            <h3 class="text-xl">
              {{ plan.name }}
            </h3>
            <p
              v-if="plan.summary"
              :class="plan.is_featured ? 'text-white/85' : 'text-mute'"
            >
              {{ plan.summary }}
            </p>
          </div>
          <UiIcon
            :name="plan.pet_limit === 1 ? 'paw-print' : plan.pet_limit === null ? 'house-heart' : 'heart-handshake'"
            :size="44"
            :class="plan.is_featured ? 'text-mint' : 'text-brand'"
          />
        </header>
        <PriceTag
          :price="plan.price"
          :per="plan.is_free ? undefined : per(plan)"
        />
        <ul class="flex flex-col gap-2">
          <li
            v-for="line in [size(plan), ...plan.features]"
            :key="line"
            class="flex items-start gap-2"
          >
            <UiIcon
              name="circle-check"
              :size="22"
              class="mt-0.5"
              :class="plan.is_featured ? 'text-mint' : 'text-mint-ink'"
            />{{ line }}
          </li>
        </ul>
        <UiTag
          v-if="current === plan.id"
          class="mt-auto"
          tone="solid"
          icon="circle-check"
        >
          {{ $t('price.current') }}
        </UiTag>
        <UiButton
          :to="to(plan)"
          size="lg"
          :class="{ 'mt-auto': current !== plan.id }"
          :tone="plan.is_featured ? 'mint' : 'soft'"
          :icon="plan.is_free ? 'paw-print' : 'credit-card'"
        >
          {{ $t(current === plan.id ? 'price.renew' : plan.is_free ? 'price.start_free' : 'price.choose') }}
        </UiButton>
      </li>
    </ul>
  </UiAsync>
</template>
