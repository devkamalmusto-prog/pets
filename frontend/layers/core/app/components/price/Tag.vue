<script setup lang="ts">
import type { Price } from '#layers/core/shared/types/billing'

/** A price in dollars and in Syrian pounds. While an offer runs, the price before it stays in sight. */
withDefaults(defineProps<{ price: Price, per?: string, size?: 'sm' | 'lg' }>(), { size: 'sm' })
const { usd, syp, date } = useFormat()
</script>

<template>
  <div class="flex flex-col gap-1">
    <p
      v-if="price.saving > 0"
      class="flex flex-wrap items-center gap-2"
    >
      <s class="tabular-nums opacity-70">{{ usd(price.list_usd) }}</s>
      <UiTag
        tone="solid"
        icon="badge-percent"
      >
        {{ $t('price.saving', { n: price.saving }) }}
      </UiTag>
    </p>
    <p
      v-if="price.usd === 0"
      class="font-extrabold"
      :class="size === 'lg' ? 'text-4xl' : 'text-2xl'"
    >
      {{ $t('price.free') }}
    </p>
    <template v-else>
      <p class="flex flex-wrap items-baseline gap-x-2">
        <b
          class="font-extrabold leading-none tabular-nums"
          :class="size === 'lg' ? 'text-5xl' : 'text-[1.6875rem]'"
        >{{ usd(price.usd) }}</b>
        <span
          v-if="per"
          class="opacity-80"
        >{{ per }}</span>
      </p>
      <p
        v-if="price.syp !== null"
        class="font-bold tabular-nums"
      >
        {{ syp(price.syp) }}
        <s
          v-if="price.saving > 0 && price.list_syp !== null"
          class="ms-1 font-medium opacity-70"
        >{{ syp(price.list_syp) }}</s>
      </p>
    </template>
    <p
      v-if="price.offer_ends_on"
      class="text-sm"
    >
      {{ $t('price.until', { date: date(price.offer_ends_on) }) }}
    </p>
  </div>
</template>
