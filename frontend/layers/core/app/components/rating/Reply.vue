<script setup lang="ts">
import type { Rating } from '#layers/core/shared/types/ratings'

const props = defineProps<{ rating: Rating }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => endpoint<Rating>(`ratings/${props.rating.id}/reply`),
  initial: () => ({ reply: props.rating.reply ?? '' }),
  required: ['reply'],
})
async function save() {
  if (await form.submit({ title: t('rating.reply_ask'), body: t('rating.reply_body'), yes: t('common.yes_send'), icon: 'reply' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiArea
      name="reply"
      :rows="2"
      :length="600"
      :label="$t('rating.reply')"
    />
    <UiActions
      icon="send"
      :ready="form.ready.value"
      :label="$t('common.send')"
    />
  </UiForm>
</template>
