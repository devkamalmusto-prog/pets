<script setup lang="ts">
definePageMeta({ needs: 'users.manage' })
const { t } = useI18n()
const { date } = useFormat()
const { data: user, loading, error, refresh } = useQuery(() => adminApi.user(String(useRoute().params.id)), { client: true, vital: true })
const facts = computed(() => user.value
  ? [
      { label: t('admin.email'), value: user.value.email, icon: 'mail', ltr: true },
      { label: t('admin.phone'), value: user.value.phone, icon: 'phone', ltr: true },
      { label: t('admin.joined'), value: date(user.value.created_at), icon: 'calendar-days' },
    ]
  : [])
const leave = useLeave()
usePageSeo(() => ({ title: user.value?.name ?? t('nav.users'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="user"
      icon="user"
      back="/admin/users"
      :title="user.name"
      :sub="user.role.name"
    >
      <template #actions>
        <UiAvatar
          :media="user.avatar"
          :name="user.name"
          :size="60"
        />
      </template>
      <UiFacts :facts="facts" />
      <AdminUserForm
        :user="user"
        @saved="leave('/admin/users')"
      />
    </UiSheet>
  </UiAsync>
</template>
