<script setup lang="ts">
const REASONS = { spam: 'megaphone', abuse: 'shield-alert', cruelty: 'paw-print', sale: 'tag', other: 'circle-help' }

const props = defineProps<{ type: 'post' | 'comment', target: string }>()
const open = defineModel<boolean>({ required: true })
const { t } = useI18n()

const form = useForm({
  to: () => communityApi.reports,
  initial: () => ({ reason: '', note: '' }),
  required: ['reason'],
  shape: values => ({ ...values, type: props.type, id: props.target }),
})

async function send() {
  if (await form.submit({ title: t('social.report_ask'), yes: t('common.yes_send'), icon: 'flag', tone: 'red' })) open.value = false
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('social.report')"
  >
    <UiForm
      :form="form"
      @submit="send"
    >
      <UiChoice
        name="reason"
        :columns="3"
        :label="$t('social.reason')"
        :choices="choicesOf(REASONS, reason => $t(`social.reasons.${reason}`))"
      />
      <UiArea
        name="note"
        :label="$t('social.note')"
        :length="300"
      />
      <UiButton
        type="submit"
        tone="red"
        icon="flag"
        :disabled="!form.ready.value"
      >
        {{ $t('common.send') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
