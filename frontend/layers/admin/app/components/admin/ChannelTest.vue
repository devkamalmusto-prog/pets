<script setup lang="ts">
import type { ChannelKey, Messaging } from '#layers/admin/shared/types/messaging'

/** Whether a channel works now, how to connect it, and a real message to try it. */
const props = defineProps<{ channel: ChannelKey, messaging: Messaging }>()
const { t } = useI18n()
const { number } = useFormat()

const on = computed(() => !!props.messaging[props.channel].enabled)
const form = useForm({ to: () => adminApi.testChannel(props.channel), initial: () => ({ to: '' }), required: props.channel === 'push' ? [] : ['to'] })
const devices = computed(() => (['android', 'ios', 'web'] as const).map(kind => ({ label: t(`messaging.device.${kind}`), value: number(props.messaging.devices[kind] ?? 0), icon: kind === 'web' ? 'globe' : 'smartphone' })))
const send = () => form.submit({ title: t(`messaging.test_${props.channel}_ask`), yes: t('messaging.test_yes'), icon: 'send' })
</script>

<template>
  <aside class="flex flex-col gap-4 rounded-tile bg-page p-4 md:p-5">
    <p
      class="flex items-center gap-3 rounded-tile p-4 font-bold leading-snug"
      :class="on ? 'bg-mint-well text-mint-ink' : 'bg-amber-well text-amber-ink'"
    >
      <UiIcon
        :name="on ? 'circle-check' : 'circle-alert'"
        :size="34"
        class="shrink-0"
      />
      {{ $t(`messaging.${channel}_${on ? 'on' : 'off'}`, { code: messaging.trial_code }) }}
    </p>
    <ol class="flex list-decimal flex-col gap-2 ps-5 marker:font-bold marker:text-brand">
      <li
        v-for="n in 3"
        :key="n"
      >
        {{ $t(`messaging.guide.${channel}_${n}`) }}
      </li>
    </ol>
    <UiFacts
      v-if="channel === 'push'"
      :facts="devices"
    />
    <UiForm
      :form="form"
      @submit="send"
    >
      <UiText
        v-if="channel !== 'push'"
        name="to"
        :type="channel === 'mail' ? 'email' : 'tel'"
        :icon="channel === 'mail' ? 'at-sign' : 'phone'"
        :label="$t(`messaging.test_${channel}`)"
      />
      <UiButton
        type="submit"
        tone="soft"
        icon="send"
        :disabled="!on || !form.ready.value"
      >
        {{ $t('messaging.test') }}
      </UiButton>
    </UiForm>
  </aside>
</template>
