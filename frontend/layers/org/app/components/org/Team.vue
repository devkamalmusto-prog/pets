<script setup lang="ts">
import type { Member } from '#layers/core/shared/types/directory'

const props = defineProps<{ organizationId: string }>()
const { t } = useI18n()
const { me } = useSession()
const act = useAct()
const list = useQuery(() => orgApi.members(props.organizationId), { client: true })
const inviting = ref(false)
const ROLES = { manager: 'settings', vet: 'stethoscope', staff: 'user' } as const

const form = useForm({ to: () => orgApi.invite(props.organizationId), initial: () => ({ login: '', role: 'staff' }), required: ['login', 'role'] })
async function invite() {
  if (!await form.submit({ title: t('org.invite_ask'), body: t('org.invite_body'), yes: t('common.yes_send'), icon: 'user-plus' })) return
  inviting.value = false
  form.reset()
  await list.refresh()
}
const remove = (member: Member) => act({ method: 'delete', to: orgApi.member(member.id), ask: { title: t('org.member_delete', { name: member.person.name }), yes: t('common.yes_delete'), icon: 'user-minus', tone: 'red' } }).then(done => done && list.refresh())
</script>

<template>
  <div class="flex justify-end">
    <UiButton
      icon="user-plus"
      @click="inviting = true"
    >
      {{ $t('org.invite') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.data.value?.length === 0"
    icon="users"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="member in list.data.value"
        :key="member.id"
        :title="member.person.name"
        :sub="$t(`profile.role.${member.role}`)"
        :to="`/people/${member.person.slug}`"
      >
        <template #lead>
          <UiAvatar
            :media="member.person.avatar"
            :name="member.person.name"
            :size="56"
          />
        </template>
        <template #state>
          <UiTag
            :tone="member.accepted ? 'mint' : 'amber'"
            :icon="member.accepted ? 'circle-check' : 'clock'"
          >
            {{ $t(member.accepted ? 'org.member_in' : 'org.member_waiting') }}
          </UiTag>
        </template>
        <UiButton
          v-if="member.person.id !== me?.id"
          tone="ghost"
          size="sm"
          icon="user-minus"
          class="text-red"
          :label="$t('common.delete')"
          @click="remove(member)"
        />
      </UiRow>
    </UiRows>
  </UiAsync>
  <UiDialog
    v-model="inviting"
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
      <UiButton
        type="submit"
        icon="send"
        :disabled="!form.ready.value"
      >
        {{ $t('common.send') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
