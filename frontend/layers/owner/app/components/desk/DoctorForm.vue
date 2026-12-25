<script setup lang="ts">
import type { Doctor } from '#layers/core/shared/types/pets'

const props = defineProps<{ petId: string, doctor: Doctor | null }>()
const open = defineModel<boolean>({ required: true })
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => props.doctor ? ownerApi.doctor(props.petId, props.doctor.id) : ownerApi.addDoctor(props.petId),
  method: props.doctor ? 'put' : 'post',
  initial: () => ({ name: props.doctor?.name ?? '', clinic_name: props.doctor?.clinic_name ?? '', phone: props.doctor?.phone ?? '', is_primary: props.doctor?.is_primary ?? false, notes: props.doctor?.notes ?? '' }),
  required: ['name'],
})
async function save() {
  if (!await form.submit({ title: t('doctors.save_ask'), yes: t('common.yes_save'), icon: 'stethoscope' })) return
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t(doctor ? 'doctors.edit' : 'doctors.add')"
  >
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiText
        name="name"
        icon="stethoscope"
        :length="80"
        :label="$t('doctors.name')"
      />
      <UiText
        name="clinic_name"
        icon="hospital"
        :length="120"
        :label="$t('doctors.clinic')"
      />
      <UiText
        name="phone"
        type="tel"
        icon="phone"
        :label="$t('doctors.phone')"
      />
      <UiText
        name="notes"
        icon="notebook-pen"
        :length="500"
        :label="$t('record.notes')"
      />
      <UiToggle
        name="is_primary"
        icon="star"
        :label="$t('doctors.primary')"
      />
      <UiButton
        type="submit"
        icon="check"
        :disabled="!form.ready.value"
      >
        {{ $t('common.save') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
