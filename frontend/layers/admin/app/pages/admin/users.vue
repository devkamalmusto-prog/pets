<script setup lang="ts">
import type { ManagedAccount } from '#layers/admin/shared/types/admin'

definePageMeta({ needs: 'users.manage' })
const { t } = useI18n()
const { me } = useSession()
const { date } = useFormat()
const act = useAct()
const api = useApi()
const { explain } = useToast()
const term = ref('')
const status = ref<string | null>(null)
const trashed = ref(false)
const list = useList(() => adminApi.users, { client: true, query: () => ({ q: term.value, status: status.value, trashed: trashed.value ? 1 : null, per_page: 12 }) })
const STATES = { active: 'circle-check', suspended: 'ban' } as const
const editing = shallowRef<ManagedAccount | null>(null)

const refresh = () => list.refresh()
const restore = (user: ManagedAccount) => act({ method: 'post', to: adminApi.restoreUser(user.id), ask: { title: t('admin.user_restore', { name: user.name }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && refresh())
const remove = (user: ManagedAccount) => act({
  method: 'delete',
  to: adminApi.user(user.id),
  ask: { title: t('admin.user_delete', { name: user.name }), body: t('admin.user_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', adminApi.restoreUser(user.id)).then(refresh, explain),
}).then(done => done && refresh())
usePageSeo(() => ({ title: t('nav.users'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.users')"
    icon="users"
  />
  <UiPanel>
    <AdminSearch
      v-model:term="term"
      v-model:status="status"
      v-model:trashed="trashed"
      bin
      :choices="choicesOf(STATES, key => $t(`admin.user.${key}`))"
      :label="$t('admin.status')"
    />
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="users"
      :title="$t('common.nothing')"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="user in list.items.value"
          :key="user.id"
          :title="user.name"
          :sub="leftToRight(user.email ?? user.phone ?? '')"
          :when="date(user.created_at, 'medium')"
        >
          <template #lead>
            <UiAvatar
              :media="user.avatar"
              :name="user.name"
              :size="52"
            />
          </template>
          <template #state>
            <UiTag icon="user">
              {{ user.role.name }}
            </UiTag>
            <UiTag
              v-if="user.status === 'suspended'"
              tone="red"
              icon="ban"
            >
              {{ $t('admin.user.suspended') }}
            </UiTag>
          </template>
          <UiButton
            v-if="user.deleted_at"
            tone="soft"
            size="sm"
            icon="undo-2"
            @click="restore(user)"
          >
            {{ $t('common.restore') }}
          </UiButton>
          <template v-else-if="user.id !== me?.id">
            <UiButton
              tone="soft"
              size="sm"
              icon="pencil"
              :label="$t('common.edit')"
              @click="editing = user"
            />
            <UiButton
              tone="ghost"
              size="sm"
              icon="trash-2"
              class="text-red"
              :label="$t('common.delete')"
              @click="remove(user)"
            />
          </template>
        </UiRow>
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
  <AdminUserForm
    v-if="editing"
    :model-value="true"
    :user="editing"
    @update:model-value="editing = null"
    @saved="refresh"
  />
</template>
