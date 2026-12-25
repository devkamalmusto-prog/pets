<script setup lang="ts">
import type { CodeReceipt } from '#layers/core/shared/types/people'

const { t } = useI18n()
const localePath = useLocalePath()
const { set } = useSession()
const receipt = useCodeReceipt()
const form = useForm({ to: () => authApi.register, initial: () => ({ name: '', login: '', password: '' }), required: ['name', 'login', 'password'] })

async function create() {
  const answer = await form.submit({ title: t('auth.register_ask'), body: t('auth.register_body'), yes: t('auth.register_yes'), icon: 'user-plus' })
  if (!answer) return
  set(answer.data.user)
  receipt.value = answer.meta as unknown as CodeReceipt
  await navigateTo(localePath('/verify'))
}
usePageSeo(() => ({ title: t('nav.register'), description: t('auth.register_sub') }))
</script>

<template>
  <AuthFrame
    picture="cat"
    :title="$t('auth.register_title')"
    :sub="$t('auth.register_sub')"
  >
    <UiForm
      :form="form"
      @submit="create"
    >
      <UiText
        name="name"
        icon="user"
        autocomplete="name"
        :length="80"
        :label="$t('auth.name')"
      />
      <UiText
        name="login"
        icon="mail"
        ltr
        autocomplete="username"
        :label="$t('auth.login')"
        :hint="$t('auth.login_hint')"
      />
      <UiText
        name="password"
        type="password"
        icon="key-round"
        autocomplete="new-password"
        :label="$t('auth.password')"
        :hint="$t('auth.password_hint')"
      />
      <UiButton
        type="submit"
        size="lg"
        icon="user-plus"
        :disabled="!form.ready.value"
      >
        {{ $t('nav.register') }}
      </UiButton>
    </UiForm>
    <UiButton
      to="/login"
      tone="ghost"
    >
      {{ $t('auth.have_account') }}
    </UiButton>
    <PriceOffer />
  </AuthFrame>
</template>
