<script setup lang="ts">
/** The email and the phone number of the account. Each changes on its own page, with a code. */
const { t } = useI18n()
const { me, set } = useSession()
const act = useAct()

const logins = computed(() => ([['email', 'at-sign'], ['phone', 'phone']] as const).map(([kind, icon]) => ({ kind, icon, value: me.value?.[kind] ?? null })))
const both = computed(() => logins.value.every(login => login.value))

async function remove(kind: 'email' | 'phone') {
  const answer = await act({ method: 'delete', to: accountApi.removeContact(kind), ask: { title: t(`account.remove_${kind}`), body: t('account.remove_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } })
  if (answer) set(answer.data)
}
</script>

<template>
  <UiRows>
    <UiRow
      v-for="login in logins"
      :key="login.kind"
      :icon="login.icon"
      :title="login.value ? leftToRight(login.value) : $t('account.not_added')"
      :sub="$t(`account.${login.kind}`)"
    >
      <UiButton
        size="sm"
        tone="soft"
        :icon="login.value ? 'pencil' : 'plus'"
        :to="`/app/profile/contact?kind=${login.kind}`"
      >
        {{ $t(login.value ? 'common.edit' : 'common.add') }}
      </UiButton>
      <UiButton
        v-if="both"
        size="sm"
        tone="ghost"
        icon="trash-2"
        :label="$t('common.delete')"
        @click="remove(login.kind)"
      />
    </UiRow>
  </UiRows>
</template>
