<script setup lang="ts">
import type { CodeReceipt } from '#layers/core/shared/types/people'

/** Tells where a code went. While no SMS company is connected it shows the trial code, so nobody waits for a message. */
defineProps<{ receipt: CodeReceipt | null, to: string }>()
</script>

<template>
  <div
    v-if="receipt"
    class="flex items-center gap-3 rounded-tile p-4"
    :class="receipt.trial_code ? 'bg-amber-well text-amber-ink' : 'bg-mint-well text-mint-ink'"
  >
    <UiIcon
      :name="receipt.channel === 'email' ? 'mail' : 'message-square-more'"
      :size="34"
      class="shrink-0"
    />
    <p class="font-bold leading-snug">
      {{ $t(receipt.trial_code ? 'code.trial' : receipt.channel === 'email' ? 'code.by_email' : 'code.by_sms', { to: leftToRight(to) }) }}
      <bdi
        v-if="receipt.trial_code"
        dir="ltr"
        class="mt-1 table text-2xl tracking-[6px]"
      >{{ receipt.trial_code }}</bdi>
    </p>
  </div>
</template>
