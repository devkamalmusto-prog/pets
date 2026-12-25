<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet, role: 'sire' | 'dam' }>()
const open = defineModel<boolean>({ required: true })
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({ to: () => ownerApi.parents(props.pet.id), initial: () => ({ role: props.role, parent_code: '' }), required: ['parent_code'] })

async function save() {
  if (!await form.submit({ title: t('family.link_ask'), body: t('family.link_body'), yes: t('common.yes_send'), icon: 'link' })) return
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('family.link_title', { role: $t(`family.role.${role[0]}`) })"
  >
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
      <UiButton
        type="submit"
        icon="link"
        :disabled="!form.ready.value"
      >
        {{ $t('family.link') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
