<script setup lang="ts">
import type { ManagedAccount } from '#layers/admin/shared/types/admin'

const props = defineProps<{ user: ManagedAccount }>()
const open = defineModel<boolean>({ required: true })
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const roles = useList(() => adminApi.rows('roles'), { client: true, query: () => ({ per_page: 50 }) })
const options = computed(() => roles.items.value.map(row => ({ value: row.id, label: row.label, icon: 'user' })))
const STATES = { active: 'circle-check', suspended: 'ban' } as const
const form = useForm({ to: () => adminApi.user(props.user.id), method: 'patch', initial: () => ({ role_id: props.user.role.id, status: props.user.status as string }), required: ['role_id', 'status'] })

async function save() {
  if (!await form.submit({ title: t('admin.user_save', { name: props.user.name }), body: t('admin.user_save_body'), yes: t('common.yes_save'), icon: 'user' })) return
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="user.name"
  >
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiSelect
        name="role_id"
        icon="user"
        :options="options"
        :label="$t('admin.role')"
      />
      <UiChoice
        name="status"
        small
        :columns="2"
        :label="$t('admin.status')"
        :choices="choicesOf(STATES, key => $t(`admin.user.${key}`))"
      />
      <UiButton
        type="submit"
        icon="check"
        :disabled="!form.ready.value || !form.dirty.value"
      >
        {{ $t('common.save') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
