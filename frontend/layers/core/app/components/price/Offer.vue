<script setup lang="ts">
/** One line about the best running offer. It leads to the prices and shows nothing when there is none. */
const { data } = useQuery(() => openApi.plans, { same: true })
const { usd, syp } = useFormat()
const best = computed(() => data.value?.filter(plan => plan.price.saving > 0).sort((a, b) => Number(b.is_featured) - Number(a.is_featured) || b.price.saving - a.price.saving)[0])
</script>

<template>
  <UiLink
    v-if="best"
    to="/pricing"
    class="flex items-center gap-3.5 rounded-tile bg-mint-well p-3.5 text-mint-ink hover:shadow-[inset_0_0_0_2px_var(--color-mint)]"
  >
    <UiIcon
      name="badge-percent"
      :size="44"
    />
    <span class="min-w-0 flex-1">
      <b class="block leading-snug">{{ $t('price.offer', { name: best.name, n: best.price.saving }) }}</b>
      <span class="text-[0.9375rem]">
        <s class="opacity-70">{{ usd(best.price.list_usd) }}</s>
        {{ usd(best.price.usd) }}<template v-if="best.price.syp !== null"> · {{ syp(best.price.syp) }}</template>
      </span>
    </span>
    <UiIcon
      name="chevron-left"
      class="ltr:-scale-x-100"
    />
  </UiLink>
</template>
