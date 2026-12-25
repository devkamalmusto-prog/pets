<script setup lang="ts">
import type { Stay } from '#layers/core/shared/types/hosting'

/** Someone answers an open call with their own words and price. */
const props = defineProps<{ stay: Stay }>()
const { t } = useI18n()
const localePath = useLocalePath()
const form = useForm({ to: () => hostingApi.offer(props.stay.id), initial: () => ({ message: '', price_per_day: props.stay.price_per_day }) })
async function send() {
  const answer = await form.submit({ title: t('stay.offer_ask', { name: props.stay.pet.name }), body: t('stay.offer_body'), yes: t('common.yes_send'), icon: 'hand-heart' })
  if (answer) await navigateTo(localePath(`/app/stays/${answer.data.id}`))
}
</script>

<template>
  <UiForm
    :form="form"
    class="rounded-tile bg-page p-4"
    @submit="send"
  >
    <h2 class="text-lg">
      {{ $t('stay.offer') }}
    </h2>
    <UiArea
      name="message"
      :rows="2"
      :length="500"
      :label="$t('stay.message')"
      :placeholder="$t('stay.offer_hint')"
    />
    <UiText
      name="price_per_day"
      type="number"
      mode="numeric"
      icon="banknote"
      :label="$t('stay.price')"
      :hint="$t('stay.price_hint')"
    />
    <UiActions
      tone="mint"
      icon="hand-heart"
      ready
      :label="$t('stay.offer')"
    />
  </UiForm>
</template>
