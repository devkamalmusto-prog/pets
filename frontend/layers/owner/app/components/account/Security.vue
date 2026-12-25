<script setup lang="ts">
const { t } = useI18n()
const { expire } = useSession()
const act = useAct()
const form = useForm({ to: () => accountApi.password, method: 'patch', initial: () => ({ current_password: '', password: '' }), required: ['current_password', 'password'] })

async function save() {
  if (await form.submit({ title: t('account.password_ask'), body: t('account.password_body'), yes: t('common.yes_save'), icon: 'key-round' })) form.reset()
}
async function everywhere() {
  const done = await act({ method: 'post', to: accountApi.everywhere, ask: { title: t('account.everywhere_ask'), body: t('account.everywhere_body'), yes: t('nav.logout_yes'), icon: 'log-out', tone: 'red' } })
  if (done) await expire()
}
</script>

<template>
  <div class="grid items-start gap-6 md:grid-cols-2">
    <AccountLogins class="md:col-span-2" />
    <AccountBlocks class="md:col-span-2" />
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiText
        name="current_password"
        type="password"
        icon="lock"
        autocomplete="current-password"
        :label="$t('account.current_password')"
      />
      <UiText
        name="password"
        type="password"
        icon="key-round"
        autocomplete="new-password"
        :label="$t('account.new_password')"
        :hint="$t('account.password_hint')"
      />
      <UiButton
        type="submit"
        icon="check"
        :disabled="!form.ready.value"
      >
        {{ $t('common.save') }}
      </UiButton>
    </UiForm>
    <div class="flex flex-col items-start gap-3 rounded-tile bg-page p-5">
      <UiWell
        icon="log-out"
        tone="red"
      />
      <h2 class="text-lg">
        {{ $t('account.everywhere') }}
      </h2>
      <p class="text-mute">
        {{ $t('account.everywhere_body') }}
      </p>
      <UiButton
        tone="line"
        class="text-red"
        @click="everywhere"
      >
        {{ $t('account.everywhere') }}
      </UiButton>
    </div>
  </div>
</template>
