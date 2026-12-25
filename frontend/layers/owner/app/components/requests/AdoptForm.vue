<script setup lang="ts">
import type { PetCard } from '#layers/core/shared/types/pets'

const props = defineProps<{ card: PetCard }>()
const { t } = useI18n()
const leave = useLeave()
const form = useForm({ to: () => ownerApi.adopt(props.card.slug), initial: () => ({ message: '' }), required: ['message'] })

async function send() {
  const answer = await form.submit({ title: t('adopt.ask_confirm', { name: props.card.name }), body: t('adopt.ask_note'), yes: t('common.yes_send'), icon: 'house-heart' })
  if (!answer) return
  await leave('/app/requests?tab=adoption')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="send"
  >
    <UiArea
      name="message"
      :rows="5"
      :length="1000"
      :label="$t('adopt.message')"
      :placeholder="$t('adopt.message_hint')"
    />
    <UiActions
      icon="send"
      :ready="form.ready.value"
      :label="$t('common.send')"
    />
  </UiForm>
</template>
