<script setup lang="ts">
import type { PetCard } from '#layers/core/shared/types/pets'

const props = defineProps<{ card: PetCard }>()
const open = defineModel<boolean>({ required: true })
const { t } = useI18n()
const localePath = useLocalePath()
const form = useForm({ to: () => ownerApi.adopt(props.card.slug), initial: () => ({ message: '' }), required: ['message'] })

async function send() {
  const answer = await form.submit({ title: t('adopt.ask_confirm', { name: props.card.name }), body: t('adopt.ask_note'), yes: t('common.yes_send'), icon: 'house-heart' })
  if (!answer) return
  open.value = false
  await navigateTo(localePath('/app/requests?tab=adoption'))
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('adopt.ask_title', { name: card.name })"
  >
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
      <UiButton
        type="submit"
        icon="send"
        :disabled="!form.ready.value"
      >
        {{ $t('common.send') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
