<script setup lang="ts">
/** Inviting another pet by the code on its collar. */
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: occasion, loading, error, refresh } = useQuery(() => ownerApi.occasion(id), { client: true, vital: true })
const form = useForm({ to: () => ownerApi.invite(id), initial: () => ({ guest_code: '' }), required: ['guest_code'] })
const leave = useLeave()
async function send() {
  if (await form.submit({ title: t('occasion.invite_ask'), yes: t('common.yes_send'), icon: 'user-plus', tone: 'mint' })) await leave(`/app/occasions/${id}`)
}
usePageSeo(() => ({ title: t('occasion.invite'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="occasion"
      icon="user-plus"
      :back="`/app/occasions/${id}`"
      :title="$t('occasion.invite')"
      :sub="occasion.title"
    >
      <UiForm
        :form="form"
        @submit="send"
      >
        <UiText
          name="guest_code"
          icon="qr-code"
          ltr
          :length="8"
          :label="$t('occasion.guest_code')"
          :hint="$t('occasion.guest_code_hint')"
        />
        <UiActions
          icon="send"
          :ready="form.ready.value"
          :label="$t('common.send')"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
