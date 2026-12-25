<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet }>()
const { t } = useI18n()
const leave = useLeave()
const form = useForm({ to: () => ownerApi.transfer(props.pet.id), initial: () => ({ login: '', message: '' }), required: ['login'] })

async function send() {
  if (!await form.submit({ title: t('owner.transfer.ask', { name: props.pet.name }), body: t('owner.transfer.body'), yes: t('common.yes_send'), icon: 'arrow-left-right', tone: 'amber' })) return
  await leave('/app/requests?tab=transfers')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="send"
  >
    <UiText
      name="login"
      icon="user"
      ltr
      :label="$t('owner.transfer.to')"
      :hint="$t('owner.transfer.to_hint')"
    />
    <UiArea
      name="message"
      :rows="2"
      :length="300"
      :label="$t('owner.transfer.message')"
    />
    <UiActions
      icon="send"
      :ready="form.ready.value"
      :label="$t('common.send')"
    />
  </UiForm>
</template>
