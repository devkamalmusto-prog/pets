<script setup lang="ts">
import type { Member } from '#layers/core/shared/types/directory'

const props = defineProps<{ organizationId: string }>()
const { t } = useI18n()
const { me } = useSession()
const act = useAct()
const list = useQuery(() => orgApi.members(props.organizationId), { client: true })

const remove = (member: Member) => act({ method: 'delete', to: orgApi.member(member.id), ask: { title: t('org.member_delete', { name: member.person.name }), yes: t('common.yes_delete'), icon: 'user-minus', tone: 'red' } }).then(done => done && list.refresh())
</script>

<template>
  <div class="flex justify-end">
    <UiButton
      icon="user-plus"
      :to="`/org/${organizationId}/team/invite`"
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
          <UiTag
            v-for="one in member.role === 'manager' ? [] : member.abilities"
            :key="one"
            :icon="WORK_ABILITIES[one]"
          >
            {{ $t(`org.ability.${one}`) }}
          </UiTag>
        </template>
        <UiButton
          v-if="member.person.id !== me?.id"
          tone="soft"
          size="sm"
          icon="shield-check"
          :label="$t('org.abilities')"
          :to="`/org/${organizationId}/team/${member.id}`"
        />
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
</template>
