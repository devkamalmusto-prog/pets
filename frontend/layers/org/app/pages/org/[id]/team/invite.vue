<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const ROLES = { manager: 'settings', vet: 'stethoscope', staff: 'user' } as const
const leave = useLeave()
const form = useForm({ to: () => orgApi.invite(id), initial: () => ({ login: '', role: 'staff' }), required: ['login', 'role'] })
async function invite() {
  if (await form.submit({ title: t('org.invite_ask'), body: t('org.invite_body'), yes: t('common.yes_send'), icon: 'user-plus' })) await leave(`/org/${id}?tab=team`)
}
</script>

<template>
  <OrgPage
    tab="team"
    icon="user-plus"
    :title="$t('org.invite')"
  >
    <UiForm
      :form="form"
      @submit="invite"
    >
      <UiText
        name="login"
        icon="user"
        ltr
        :label="$t('org.invite_login')"
        :hint="$t('org.invite_hint')"
      />
      <UiChoice
        name="role"
        :columns="3"
        :label="$t('org.role')"
        :choices="choicesOf(ROLES, role => $t(`profile.role.${role}`))"
      />
      <UiActions
        icon="send"
        :ready="form.ready.value"
        :label="$t('common.send')"
      />
    </UiForm>
  </OrgPage>
</template>
