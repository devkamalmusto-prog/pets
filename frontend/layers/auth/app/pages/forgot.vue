<script setup lang="ts">
import type { CodeReceipt } from '#layers/core/shared/types/people'

const { t } = useI18n()
const localePath = useLocalePath()

const step = ref(0)
const receipt = shallowRef<CodeReceipt | null>(null)
const way = ref<string | null>('sms')
const ask = useForm<{ login: string }, null>({ to: () => authApi.forgot, initial: () => ({ login: '' }), required: ['login'] })
const change = useForm({
  to: () => authApi.reset,
  initial: () => ({ code: '', password: '' }),
  required: ['code', 'password'],
  shape: values => ({ ...values, login: ask.values.login }),
})
const steps = computed(() => [{ label: t('auth.step_login'), icon: 'user' }, { label: t('auth.step_code'), icon: 'key-round' }])
const ways = computed(() => [{ value: 'sms', label: t('auth.by_sms'), icon: 'message-square-more' }, { value: 'email', label: t('auth.by_email'), icon: 'mail' }])
watch(way, () => ask.reset())

async function send() {
  const answer = await ask.submit(null)
  if (!answer) return
  receipt.value = answer.meta as unknown as CodeReceipt
  step.value = 1
}
async function save() {
  if (await change.submit({ title: t('auth.reset_ask'), body: t('auth.reset_body'), yes: t('common.yes_save'), icon: 'key-round' })) await navigateTo(localePath('/login'))
}
function again() {
  change.reset()
  step.value = 0
}

usePageSeo(() => ({ title: t('auth.forgot'), hidden: true }))
</script>

<template>
  <AuthFrame
    picture="cat"
    :title="$t('auth.forgot_title')"
    :sub="$t('auth.forgot_sub')"
  >
    <UiSteps
      :steps="steps"
      :at="step"
    />
    <UiForm
      v-if="step === 0"
      :form="ask"
      @submit="send"
    >
      <UiChoice
        :model-value="way"
        :columns="2"
        :choices="ways"
        :label="$t('auth.way')"
        @update:model-value="way = $event ?? way"
      />
      <UiText
        :key="way ?? ''"
        name="login"
        :type="way === 'email' ? 'email' : 'tel'"
        :icon="way === 'email' ? 'at-sign' : 'phone'"
        :autocomplete="way === 'email' ? 'email' : 'tel'"
        :label="$t(way === 'email' ? 'auth.email' : 'auth.phone')"
        :hint="way === 'email' ? undefined : $t('auth.login_hint')"
      />
      <UiButton
        type="submit"
        size="lg"
        icon="send"
        :disabled="!ask.ready.value"
        :busy="ask.busy.value"
      >
        {{ $t('auth.send_code') }}
      </UiButton>
    </UiForm>
    <UiForm
      v-else
      :form="change"
      @submit="save"
    >
      <UiCodeNote
        :receipt="receipt"
        :to="ask.values.login"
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
      <UiText
        name="password"
        type="password"
        icon="key-round"
        autocomplete="new-password"
        :label="$t('auth.new_password')"
        :hint="$t('auth.password_hint')"
      />
      <UiButton
        type="submit"
        size="lg"
        icon="check"
        :disabled="!change.ready.value"
      >
        {{ $t('common.save') }}
      </UiButton>
      <UiButton
        tone="ghost"
        icon="refresh-cw"
        @click="again"
      >
        {{ $t('auth.resend') }}
      </UiButton>
    </UiForm>
  </AuthFrame>
</template>
