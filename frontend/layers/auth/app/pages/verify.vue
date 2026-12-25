<script setup lang="ts">
import type { CodeReceipt } from '#layers/core/shared/types/people'

definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { me } = useSession()
const welcome = useWelcome()
const api = useApi()
const { say, explain } = useToast()
const receipt = useCodeReceipt()
const sending = ref(false)
const form = useForm({ to: () => authApi.verify, initial: () => ({ code: '' }), required: ['code'] })

async function confirm() {
  const answer = await form.submit(null)
  if (answer) await welcome(answer.data)
}
async function resend() {
  sending.value = true
  await api.send('post', authApi.resend).then((answer) => {
    receipt.value = answer.meta as unknown as CodeReceipt
    say(answer.message)
  }, explain)
  sending.value = false
}
usePageSeo(() => ({ title: t('auth.verify_title'), hidden: true }))
</script>

<template>
  <AuthFrame
    :title="$t('auth.verify_title')"
    :sub="$t('auth.verify_sub', { login: leftToRight(me?.email ?? me?.phone ?? '') })"
  >
    <UiForm
      :form="form"
      @submit="confirm"
    >
      <UiCodeNote
        :receipt="receipt"
        :to="me?.email ?? me?.phone ?? ''"
      />
      <UiText
        name="code"
        icon="shield-check"
        mode="numeric"
        ltr
        autocomplete="one-time-code"
        :length="6"
        :label="$t('auth.code')"
      />
      <UiButton
        type="submit"
        size="lg"
        icon="check"
        :disabled="!form.ready.value"
        :busy="form.busy.value"
      >
        {{ $t('auth.confirm') }}
      </UiButton>
    </UiForm>
    <div class="flex flex-wrap justify-between gap-2">
      <UiButton
        tone="soft"
        icon="send"
        :busy="sending"
        @click="resend"
      >
        {{ $t('auth.resend') }}
      </UiButton>
      <UiButton
        to="/app"
        tone="ghost"
      >
        {{ $t('auth.later') }}
      </UiButton>
    </div>
  </AuthFrame>
</template>
