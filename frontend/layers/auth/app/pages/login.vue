<script setup lang="ts">
const { t } = useI18n()
const route = useRoute()
const welcome = useWelcome()
const form = useForm({ to: () => authApi.login, initial: () => ({ login: '', password: '' }), required: ['login', 'password'] })

async function enter() {
  const answer = await form.submit(null)
  if (answer) await welcome(answer.data.user)
}
usePageSeo(() => ({ title: t('nav.login'), hidden: true }))
</script>

<template>
  <AuthFrame
    :title="$t('auth.login_title')"
    :sub="$t('auth.login_sub')"
  >
    <UiForm
      :form="form"
      @submit="enter"
    >
      <UiText
        name="login"
        icon="user"
        ltr
        autocomplete="username"
        :label="$t('auth.login')"
      />
      <UiText
        name="password"
        type="password"
        icon="key-round"
        autocomplete="current-password"
        :label="$t('auth.password')"
      />
      <UiButton
        type="submit"
        size="lg"
        icon="log-in"
        :disabled="!form.ready.value"
        :busy="form.busy.value"
      >
        {{ $t('nav.login') }}
      </UiButton>
    </UiForm>
    <div class="flex flex-wrap justify-between gap-2">
      <UiButton
        :to="`/register${route.query.next ? `?next=${encodeURIComponent(String(route.query.next))}` : ''}`"
        tone="soft"
        icon="user-plus"
      >
        {{ $t('nav.register') }}
      </UiButton>
      <UiButton
        to="/forgot"
        tone="ghost"
      >
        {{ $t('auth.forgot') }}
      </UiButton>
    </div>
    <PriceOffer />
  </AuthFrame>
</template>
