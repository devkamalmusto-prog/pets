<script setup lang="ts">
import type { Medicine } from '#layers/core/shared/types/schedule'

const props = defineProps<{ petId: string, by: Door, medicine?: Medicine | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const api = careApi(props.by, props.petId)
const one = props.medicine

const form = useForm({
  to: () => one ? api.medicine(one.id) : api.prescribe,
  method: one ? 'put' : 'post',
  initial: () => ({
    name: one?.name ?? '',
    dose: one?.dose ?? '',
    times_per_day: String(one?.times_per_day ?? 1),
    starts_on: one?.starts_on ?? dayFrom(),
    ends_on: one ? one.ends_on ?? '' : dayFrom(6),
    instructions: one?.instructions ?? '',
  }),
  required: ['name', 'times_per_day', 'starts_on'],
  shape: values => ({ ...values, times_per_day: Number(values.times_per_day) }),
})
const times = computed(() => [1, 2, 3, 4].map(n => ({ value: String(n), label: t('medicine.times', { n }, n), icon: 'alarm-clock-check' })))

async function save() {
  if (await form.submit({ title: t('medicine.save_ask', { name: form.values.name }), yes: t('common.yes_save'), icon: 'pill' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="name"
        icon="pill"
        :length="120"
        :label="$t('medicine.name')"
      />
      <UiText
        name="dose"
        icon="droplet"
        :length="120"
        :label="$t('medicine.dose')"
        :placeholder="$t('medicine.dose_hint')"
      />
    </div>
    <UiChoice
      name="times_per_day"
      small
      :columns="2"
      :wide="4"
      :label="$t('medicine.times_label')"
      :choices="times"
    />
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="starts_on"
        type="date"
        icon="calendar-days"
        :label="$t('medicine.from')"
      />
      <UiText
        name="ends_on"
        type="date"
        icon="calendar-check"
        :min="form.values.starts_on"
        :label="$t('medicine.to')"
        :hint="$t('medicine.to_hint')"
      />
    </div>
    <UiArea
      name="instructions"
      :rows="2"
      :length="500"
      :label="$t('medicine.instructions')"
    />
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
