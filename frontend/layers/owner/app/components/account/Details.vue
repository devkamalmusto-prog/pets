<script setup lang="ts">
const { t } = useI18n()
const { me, set } = useSession()
const account = me.value!
const form = useForm({
  to: () => accountApi.me,
  method: 'patch',
  initial: () => ({
    name: account.name,
    email: account.email ?? '',
    phone: account.phone ?? '',
    bio: account.bio ?? '',
    avatar_id: account.avatar?.id ?? null as string | null,
    emergency_contact_name: account.emergency_contact_name ?? '',
    emergency_contact_phone: account.emergency_contact_phone ?? '',
    ...addressFields(account.address),
  }),
  required: ['name'],
})
async function save() {
  const answer = await form.submit({ title: t('account.save_ask'), yes: t('common.yes_save'), icon: 'user' })
  if (answer) set(answer.data)
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-6 gap-y-1.5 md:grid-cols-2">
      <UiPhoto
        name="avatar_id"
        collection="avatar"
        :current="account.avatar"
        :label="$t('account.photo')"
      />
      <UiArea
        name="bio"
        :rows="4"
        :length="300"
        :label="$t('account.bio')"
      />
      <UiText
        name="name"
        icon="user"
        autocomplete="name"
        :length="80"
        :label="$t('account.name')"
      />
      <UiText
        name="phone"
        type="tel"
        icon="phone"
        autocomplete="tel"
        :label="$t('account.phone')"
      />
      <UiText
        name="email"
        type="email"
        icon="mail"
        autocomplete="email"
        :label="$t('account.email')"
      />
      <UiText
        name="emergency_contact_name"
        icon="heart-handshake"
        :length="80"
        :label="$t('account.contact_name')"
      />
      <UiText
        name="emergency_contact_phone"
        type="tel"
        icon="phone"
        :label="$t('account.contact_phone')"
      />
    </div>
    <UiPlace />
    <UiButton
      type="submit"
      icon="check"
      class="md:self-end"
      :disabled="!form.ready.value || !form.dirty.value"
    >
      {{ $t('common.save') }}
    </UiButton>
  </UiForm>
</template>
