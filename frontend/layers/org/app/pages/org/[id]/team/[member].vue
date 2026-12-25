<script setup lang="ts">
import type { MemberRole, WorkAbility } from '#layers/core/shared/types/directory'

definePageMeta({ needs: 'account' })
const { id, member } = useRoute().params as { id: string, member: string }
const { t } = useI18n()
const leave = useLeave()
const team = useQuery(() => orgApi.members(id), { client: true })
const row = computed(() => team.data.value?.find(one => one.id === member) ?? null)
const form = useForm({
  to: () => orgApi.change(id, member),
  method: 'put',
  initial: () => ({ role: 'staff' as MemberRole, abilities: [] as WorkAbility[] }),
  required: ['role'],
})
watch(row, now => now && Object.assign(form.values, { role: now.role, abilities: [...now.abilities] }), { immediate: true })
async function save() {
  if (await form.submit({ title: t('org.member_save', { name: row.value!.person.name }), yes: t('common.yes_save'), icon: 'shield-check' })) await leave(`/org/${id}?tab=team`)
}
</script>

<template>
  <OrgPage
    tab="team"
    icon="shield-check"
    wide
    :title="row?.person.name ?? $t('org.abilities')"
  >
    <UiAsync
      :loading="team.loading.value"
      :error="team.error.value"
      :empty="!row"
      icon="users"
      @retry="team.refresh"
    >
      <UiForm
        :form="form"
        @submit="save"
      >
        <UiChoice
          name="role"
          :columns="3"
          :label="$t('org.role')"
          :choices="choicesOf(MEMBER_ROLES, role => $t(`profile.role.${role}`))"
        />
        <OrgAbilities />
        <UiActions
          icon="check"
          :ready="form.ready.value"
          :label="$t('common.save')"
        />
      </UiForm>
    </UiAsync>
  </OrgPage>
</template>
