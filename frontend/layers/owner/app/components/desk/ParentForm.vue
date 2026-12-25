<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet, role: 'sire' | 'dam' }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({ to: () => ownerApi.parents(props.pet.id), initial: () => ({ role: props.role, parent_code: '' }), required: ['parent_code'] })

async function save() {
  if (!await form.submit({ title: t('family.link_ask'), body: t('family.link_body'), yes: t('common.yes_send'), icon: 'link' })) return
  emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiText
      name="parent_code"
      icon="qr-code"
      ltr
      :length="8"
      :label="$t('pet.code')"
      :hint="$t('family.code_hint')"
    />
    <UiActions
      icon="link"
      :ready="form.ready.value"
      :label="$t('family.link')"
    />
  </UiForm>
</template>
