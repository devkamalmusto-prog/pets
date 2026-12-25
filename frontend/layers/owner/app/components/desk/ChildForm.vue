<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

/** Links a child that already has a card, whoever keeps it now. */
const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({ to: () => ownerApi.children(props.pet.id), initial: () => ({ child_code: '' }), required: ['child_code'] })
const save = () => form.submit({ title: t('family.child_ask', { name: props.pet.name }), body: t('family.link_body'), yes: t('common.yes_send'), icon: 'baby' }).then(done => done && emit('saved'))
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiText
      name="child_code"
      icon="qr-code"
      ltr
      :length="8"
      :label="$t('family.child_code')"
      :hint="$t('family.code_hint')"
    />
    <UiActions
      icon="link"
      :ready="form.ready.value"
      :label="$t('family.link')"
    />
  </UiForm>
</template>
