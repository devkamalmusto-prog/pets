<script setup lang="ts">
import type { Doctor, MedicalRecord, RecordKind } from '#layers/core/shared/types/pets'

/** The one form for medical records. Owners keep their notes with it, vets seal theirs. */
const props = defineProps<{
  petId: string
  by: Door
  speciesId: string
  /** Present when an owner edits a record of their own. */
  record?: MedicalRecord | null
  /** What is already known, for example the vaccine that fell due. */
  preset?: { kind?: RecordKind, title?: string, protocol_id?: string | null }
  /** The visit this record closes. */
  appointmentId?: string | null
  doctors?: Doctor[]
  /** The sealed record this one corrects. */
  amends?: MedicalRecord | null
}>()
const emit = defineEmits<{ saved: [record: MedicalRecord] }>()
const { t } = useI18n()

const api = careApi(props.by, props.petId)
const from = props.record ?? props.amends
const form = useForm({
  to: () => props.record ? api.record(props.record.id) : api.addRecord,
  method: props.record ? 'put' : 'post',
  initial: () => ({
    kind: from?.kind ?? props.preset?.kind ?? null as RecordKind | null,
    title: from?.title ?? props.preset?.title ?? '',
    protocol_id: from?.protocol?.id ?? props.preset?.protocol_id ?? null,
    recorded_on: from?.recorded_on ?? dayFrom(),
    next_due_on: from?.next_due_on ?? '',
    visit_reason: from?.visit_reason ?? '',
    symptoms: from?.symptoms ?? '',
    diagnosis: from?.diagnosis ?? '',
    advice: from?.advice ?? '',
    notes: from?.notes ?? '',
    prescriptions: (from?.prescriptions ?? []).map(row => ({ ...row })),
    weight_kg: from?.weight_kg ?? null as number | null,
    temperature: from?.temperature ?? null as number | null,
    attachments: from?.attachments.map(file => file.id) ?? [] as string[],
    doctor_id: from?.doctor?.id ?? null as string | null,
    doctor_name: '',
  }),
  required: ['kind', 'title', 'recorded_on'],
  shape: ({ doctor_id, doctor_name, ...values }) => ({
    ...values,
    prescriptions: values.prescriptions.filter(row => row.name.trim()),
    ...(props.appointmentId ? { appointment_id: props.appointmentId } : {}),
    ...(props.by === 'vet' ? { amends_id: props.amends?.id } : { doctor_id, doctor_name: doctor_id ? null : doctor_name }),
  }),
})
const { values } = form
watch(() => values.kind, kind => form.require('weight_kg', kind === 'weight'), { immediate: true })

const steps = computed(() => [{ label: t('record.step_what'), icon: 'clipboard-list' }, { label: t('record.step_more'), icon: 'notebook-pen' }])
const step = ref(0)
const firstReady = computed(() => form.stepReady(['kind', 'title', 'recorded_on', 'next_due_on', 'protocol_id', 'weight_kg']))

const planned = computed(() => values.kind === 'vaccine' || values.kind === 'deworming')
const clinical = computed(() => !!values.kind && ['visit', 'surgery', 'lab', 'allergy', 'medication'].includes(values.kind))
const { options: protocols } = useOptions(() => 'protocols', () => props.speciesId)
const plans = computed(() => protocols.value.filter(plan => plan.kind === values.kind).map(plan => ({ ...plan, icon: RECORD_KINDS[values.kind!] })))
const doctors = computed(() => (props.doctors ?? []).map(doctor => ({ value: doctor.id, label: doctor.name, icon: 'stethoscope' })))

/** Choosing the vaccine names the record, so the owner types nothing. */
watch(() => values.protocol_id, (id) => {
  const plan = protocols.value.find(option => option.value === id)
  if (plan) form.change('title', plan.label)
})

async function save() {
  if (step.value === 0) return void (step.value = 1)
  const sealed = props.by === 'vet'
  const answer = await form.submit({
    title: t(sealed ? 'record.seal_ask' : 'record.save_ask'),
    body: sealed ? t('record.seal_body') : undefined,
    yes: t(sealed ? 'record.seal_yes' : 'common.yes_save'),
    icon: sealed ? 'shield-check' : 'syringe',
  })
  if (answer) emit('saved', answer.data)
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <UiSteps
      :steps="steps"
      :at="step"
    />
    <UiForm
      :form="form"
      @submit="save"
    >
      <template v-if="step === 0">
        <UiChoice
          name="kind"
          small
          :columns="2"
          :wide="4"
          :label="$t('record.kind')"
          :choices="choicesOf(RECORD_KINDS, kind => $t(`record.kinds.${kind}`))"
        />
        <UiSelect
          v-if="planned"
          name="protocol_id"
          icon="syringe"
          :options="plans"
          :label="$t('record.plan')"
        />
        <UiText
          name="title"
          icon="pencil"
          :length="120"
          :label="$t('record.title')"
          :placeholder="$t('record.title_hint')"
        />
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiText
            name="recorded_on"
            type="date"
            icon="calendar-days"
            :max="dayFrom()"
            :label="$t('record.on')"
          />
          <UiText
            v-if="values.kind === 'weight'"
            name="weight_kg"
            type="number"
            mode="decimal"
            icon="weight"
            ltr
            :label="$t('record.weight')"
          />
          <UiText
            v-else
            name="next_due_on"
            type="date"
            icon="calendar-clock"
            :min="dayFrom(1)"
            :label="$t('record.next_on')"
            :hint="planned ? $t('record.next_hint') : undefined"
          />
        </div>
      </template>
      <template v-else>
        <div
          v-if="by === 'owner'"
          class="grid gap-x-4 gap-y-1.5 md:grid-cols-2"
        >
          <UiSelect
            name="doctor_id"
            icon="stethoscope"
            :options="doctors"
            :label="$t('pet.vet')"
          />
          <UiText
            v-if="!values.doctor_id"
            name="doctor_name"
            icon="user-plus"
            :length="80"
            :label="$t('record.new_doctor')"
          />
        </div>
        <div
          v-if="clinical"
          class="grid gap-x-4 gap-y-1.5 md:grid-cols-2"
        >
          <UiText
            name="visit_reason"
            icon="circle-help"
            :length="300"
            :label="$t('record.reason')"
          />
          <UiText
            name="diagnosis"
            icon="clipboard-check"
            :length="1000"
            :label="$t('record.diagnosis')"
          />
          <UiText
            name="symptoms"
            icon="activity"
            :length="1000"
            :label="$t('record.symptoms')"
          />
          <UiText
            v-if="by === 'vet'"
            name="temperature"
            type="number"
            mode="decimal"
            icon="thermometer"
            ltr
            :label="$t('record.temperature')"
          />
        </div>
        <template v-if="clinical">
          <RecordPrescriptions />
          <UiArea
            name="advice"
            :rows="2"
            :length="1000"
            :label="$t('record.advice')"
            :placeholder="$t('record.advice_hint')"
          />
        </template>
        <UiArea
          name="notes"
          :rows="2"
          :length="1000"
          :label="$t('record.notes')"
        />
        <UiFiles
          name="attachments"
          collection="medical"
          pdf
          :max="6"
          :current="from?.attachments"
          :label="$t('record.files')"
        />
      </template>
      <UiActions
        :back="step === 1"
        :icon="step === 0 ? undefined : by === 'vet' ? 'shield-check' : 'check'"
        :ready="step === 0 ? firstReady : form.ready.value"
        :label="$t(step === 0 ? 'common.next' : by === 'vet' ? 'record.seal' : 'common.save')"
        @back="step = 0"
      />
    </UiForm>
  </div>
</template>
