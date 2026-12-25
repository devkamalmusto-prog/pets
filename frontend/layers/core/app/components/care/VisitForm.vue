<script setup lang="ts">
import type { Appointment } from '#layers/core/shared/types/schedule'
import type { Doctor, RecordKind } from '#layers/core/shared/types/pets'

/** Books a visit or moves it. The owner and the vet fill the same form. */
const props = defineProps<{ petId: string, by: Door, appointment?: Appointment | null, doctors?: Doctor[] }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const api = careApi(props.by, props.petId)
const one = props.appointment

const KINDS = ['visit', 'vaccine', 'lab', 'surgery', 'deworming'] as const
const kinds = computed(() => KINDS.map(value => ({ value, label: t(`record.kinds.${value}`), icon: RECORD_KINDS[value] })))
const doctors = computed(() => (props.doctors ?? []).map(doctor => ({ value: doctor.id, label: doctor.name, icon: 'stethoscope' })))

const form = useForm({
  to: () => one ? api.appointment(one.id) : api.book,
  method: one ? 'put' : 'post',
  initial: () => ({
    kind: one?.kind ?? 'visit' as RecordKind,
    title: one?.title ?? '',
    starts_at: toMinute(one?.starts_at) || `${dayFrom(1)}T10:00`,
    doctor_id: one?.doctor?.id ?? props.doctors?.find(doctor => doctor.is_primary)?.id ?? null as string | null,
    notes: one?.notes ?? '',
  }),
  required: ['kind', 'title', 'starts_at'],
  shape: ({ doctor_id, ...values }) => ({ ...values, starts_at: fromMinute(values.starts_at), ...(props.by === 'owner' ? { doctor_id } : {}) }),
})

async function save() {
  if (await form.submit({ title: t(one ? 'visit.move_ask' : 'visit.book_ask'), yes: t(one ? 'common.yes_save' : 'common.yes_add'), icon: 'calendar-plus' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiChoice
      name="kind"
      :columns="3"
      :wide="5"
      :label="$t('visit.kind')"
      :choices="kinds"
    />
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="title"
        icon="pencil"
        :length="120"
        :label="$t('visit.title')"
        :placeholder="$t('visit.title_hint')"
      />
      <UiText
        name="starts_at"
        type="datetime-local"
        icon="calendar-clock"
        :min="minuteNow()"
        :label="$t('visit.when')"
      />
      <UiSelect
        v-if="by === 'owner' && doctors.length"
        name="doctor_id"
        icon="stethoscope"
        :options="doctors"
        :label="$t('pet.vet')"
      />
      <UiText
        name="notes"
        icon="notebook-pen"
        :length="500"
        :label="$t('record.notes')"
      />
    </div>
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
