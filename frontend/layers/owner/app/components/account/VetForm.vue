<script setup lang="ts">
import type { ManagedVet } from '#layers/core/shared/types/directory'

const props = defineProps<{ profile: ManagedVet | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => accountApi.vet,
  method: 'put',
  initial: () => ({
    specialty_id: props.profile?.specialty?.id ?? null as string | null,
    license_number: props.profile?.license_number ?? '',
    license_id: props.profile?.license?.id ?? null as string | null,
    phone: props.profile?.phone ?? '',
    experience_years: props.profile?.experience_years ?? null as number | null,
    about: props.profile?.about ?? '',
    ...addressFields(props.profile?.address),
  }),
  required: ['license_number', 'governorate_id'],
})
async function save() {
  if (await form.submit({ title: t(props.profile ? 'vet_profile.save_ask' : 'vet_profile.apply_ask'), body: t('vet_profile.ask_body'), yes: t('common.yes_send'), icon: 'stethoscope' })) emit('saved')
}
</script>

<template>
  <ReviewState
    v-if="profile"
    :status="profile.status"
    :note="profile.review_note"
  />
  <p
    v-else
    class="text-mute"
  >
    {{ $t('vet_profile.intro') }}
  </p>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-6 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="license_number"
        icon="badge-check"
        ltr
        :length="60"
        :label="$t('vet_profile.license')"
      />
      <UiSelect
        name="specialty_id"
        list="specialties"
        icon="stethoscope"
        :label="$t('filters.specialty')"
      />
      <UiText
        name="phone"
        type="tel"
        icon="phone"
        :label="$t('vet_profile.phone')"
      />
      <UiText
        name="experience_years"
        type="number"
        mode="numeric"
        icon="star"
        ltr
        :label="$t('vet_profile.years')"
      />
      <UiArea
        name="about"
        :rows="3"
        :length="1000"
        :label="$t('profile.about')"
      />
      <UiPhoto
        name="license_id"
        collection="license"
        icon="file-badge"
        :current="profile?.license"
        :label="$t('vet_profile.license_photo')"
      />
    </div>
    <UiPlace pin />
    <UiButton
      type="submit"
      icon="send"
      class="md:self-end"
      :disabled="!form.ready.value || !form.dirty.value"
    >
      {{ $t(profile ? 'common.save' : 'vet_profile.apply') }}
    </UiButton>
  </UiForm>
</template>
