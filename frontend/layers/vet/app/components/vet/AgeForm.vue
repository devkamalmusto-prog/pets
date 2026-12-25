<script setup lang="ts">
import type { VetPetFile } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: VetPetFile }>()
const open = defineModel<boolean>({ required: true })
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { age } = useFormat()
const form = useForm({ to: () => vetApi.confirmAge(props.pet.id), initial: () => ({ birth_date: props.pet.birth_date ?? '', is_birth_estimated: props.pet.is_birth_estimated }), required: ['birth_date'] })

async function save() {
  if (!await form.submit({ title: t('vet.age_ask', { name: props.pet.name, age: age(form.values.birth_date, form.values.is_birth_estimated) }), body: t('vet.age_body'), yes: t('record.seal_yes'), icon: 'shield-check' })) return
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('vet.confirm_age')"
  >
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiText
        name="birth_date"
        type="date"
        icon="cake"
        :max="dayFrom()"
        :label="$t('vet.birth')"
      />
      <UiToggle
        name="is_birth_estimated"
        icon="circle-help"
        :label="$t('vet.estimated')"
      />
      <UiButton
        type="submit"
        icon="shield-check"
        :disabled="!form.ready.value"
      >
        {{ $t('vet.confirm_age') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
