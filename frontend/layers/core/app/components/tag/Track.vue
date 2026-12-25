<script setup lang="ts">
import type { OrderStatus } from '#layers/core/shared/types/tags'

/** How far an order has come, step by step. */
const props = defineProps<{ status: OrderStatus }>()
const STEPS = ['waiting', 'paid', 'printing', 'shipped', 'delivered'] as const
const at = computed(() => STEPS.findIndex(step => step === props.status))
</script>

<template>
  <ol class="grid grid-cols-5 gap-1.5">
    <li
      v-for="(step, index) in STEPS"
      :key="step"
      class="flex flex-col items-center gap-1 border-t-4 pt-2 text-center text-xs font-bold md:text-sm"
      :class="index <= at ? 'border-mint text-mint-ink' : 'border-well text-mute'"
      :aria-current="index === at ? 'step' : undefined"
    >
      <UiIcon
        :name="ORDER_STATUS[step].icon"
        :size="26"
      />
      {{ $t(`order.status.${step}`) }}
    </li>
  </ol>
</template>
