<script setup lang="ts">
const { t } = useI18n()
const localePath = useLocalePath()
const step = ref(0)
const ask = useForm({ to: () => authApi.forgot, initial: () => ({ login: '' }), required: ['login'] })
const change = useForm({
  to: () => authApi.reset,
  initial: () => ({ code: '', password: '' }),
  required: ['code', 'password'],
  shape: values => ({ ...values, login: ask.values.login }),
})
const steps = computed(() => [{ label: t('auth.step_login'), icon: 'user' }, { label: t('auth.step_code'), icon: 'key-round' }])

async function send() {
  if (await ask.submit(null)) step.value = 1
}
async function save() {
  if (await change.submit({ title: t('auth.reset_ask'), yes: t('common.yes_save'), icon: 'key-round' })) await navigateTo(localePath('/login'))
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
      <UiText
        name="login"
        icon="user"
        ltr
        autocomplete="username"
        :label="$t('auth.login')"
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
    </UiForm>
  </AuthFrame>
</template>
