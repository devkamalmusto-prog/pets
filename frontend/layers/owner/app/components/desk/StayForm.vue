<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

/** Handing the pet to someone for some days. They get a guide link that closes on its own. */
const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => ownerApi.startCare(props.pet.id),
  initial: () => ({ caretaker_name: '', caretaker_phone: '', starts_on: dayFrom(), ends_on: dayFrom(7), notes: '' }),
  required: ['caretaker_name', 'starts_on', 'ends_on'],
})
async function start() {
  if (await form.submit({ title: t('stay.start_ask', { name: props.pet.name }), body: t('stay.start_body'), yes: t('common.yes_add'), icon: 'hand-heart' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="start"
  >
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="caretaker_name"
        icon="user"
        :length="80"
        :label="$t('stay.name')"
      />
      <UiText
        name="caretaker_phone"
        type="tel"
        icon="phone"
        :label="$t('stay.phone')"
      />
      <UiText
        name="starts_on"
        type="date"
        icon="calendar-days"
        :min="dayFrom()"
        :label="$t('stay.from')"
      />
      <UiText
        name="ends_on"
        type="date"
        icon="calendar-days"
        :min="form.values.starts_on"
        :label="$t('stay.to')"
      />
    </div>
    <UiArea
      name="notes"
      :rows="2"
      :length="1000"
      :label="$t('stay.notes')"
    />
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
