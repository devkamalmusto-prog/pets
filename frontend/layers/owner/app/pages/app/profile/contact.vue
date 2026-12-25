<script setup lang="ts">
import type { CodeReceipt } from '#layers/core/shared/types/people'

/** A new email or phone number: the password first, then the code that reaches the new one. */
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const localePath = useLocalePath()
const { me, set } = useSession()

const KINDS = { email: 'at-sign', phone: 'phone' } as const
const kind = useTab(() => ['email', 'phone'] as const, 'kind')
const now = computed(() => me.value?.[kind.value] ?? null)
const step = ref(0)
const receipt = shallowRef<CodeReceipt | null>(null)

const ask = useForm<{ login: string, password: string }, null>({ to: () => accountApi.contact, initial: () => ({ login: '', password: '' }), required: ['login', 'password'] })
const confirm = useForm({ to: () => accountApi.confirmContact, initial: () => ({ code: '' }), required: ['code'] })
const steps = computed(() => [{ label: t(`account.new_${kind.value}`), icon: KINDS[kind.value] }, { label: t('account.step_code'), icon: 'shield-check' }])
const title = computed(() => t(now.value ? `account.change_${kind.value}` : `account.add_${kind.value}`))

async function send() {
  const answer = await ask.submit({ title: t('account.contact_ask'), body: t('account.contact_body', { to: leftToRight(ask.values.login) }), yes: t('account.contact_yes'), icon: 'send' })
  if (!answer) return
  receipt.value = answer.meta as unknown as CodeReceipt
  step.value = 1
}
async function save() {
  const answer = await confirm.submit(null)
  if (!answer) return
  set(answer.data)
  await navigateTo(localePath('/app/profile?tab=security'))
}
function again() {
  confirm.reset()
  step.value = 0
}

usePageSeo(() => ({ title: title.value, hidden: true }))
</script>

<template>
  <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
    <UiPageHead
      :title="title"
      :sub="now ? $t('account.contact_now', { now: leftToRight(now) }) : undefined"
      :icon="KINDS[kind]"
      back="/app/profile?tab=security"
    />
    <UiPanel>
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
          :type="kind === 'email' ? 'email' : 'tel'"
          :icon="KINDS[kind]"
          :autocomplete="kind === 'email' ? 'email' : 'tel'"
          :label="$t(`account.new_${kind}`)"
        />
        <UiText
          name="password"
          type="password"
          icon="lock"
          autocomplete="current-password"
          :label="$t('account.current_password')"
          :hint="$t('account.contact_password_hint')"
        />
        <UiActions
          icon="send"
          :ready="ask.ready.value"
          :label="$t('account.contact_send')"
        />
      </UiForm>
      <UiForm
        v-else
        :form="confirm"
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
          :label="$t('account.code')"
        />
        <UiActions
          back
          icon="check"
          :ready="confirm.ready.value"
          :busy="confirm.busy.value"
          :label="$t('account.contact_save')"
          @back="again"
        />
      </UiForm>
    </UiPanel>
  </div>
</template>
