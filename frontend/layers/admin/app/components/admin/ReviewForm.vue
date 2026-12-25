<script setup lang="ts">
import type { ManagedOrganization, ManagedVet } from '#layers/core/shared/types/directory'

const props = defineProps<{ row: ManagedOrganization | ManagedVet, kind: 'organizations' | 'vets' }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { area } = useFormat()

const name = computed(() => 'person' in props.row ? props.row.person.name : props.row.name)
const place = computed(() => 'person' in props.row ? props.row.address : props.row.branches[0]?.address)
const facts = computed(() => [
  { label: t('admin.license'), value: props.row.license_number, icon: 'badge-check', ltr: true },
  { label: t('admin.phone'), value: props.row.phone, icon: 'phone', ltr: true },
  { label: t('profile.area'), value: [area(place.value), place.value?.address].filter(Boolean).join(' - '), icon: 'map-pin' },
  { label: t('filters.specialty'), value: 'specialty' in props.row ? props.row.specialty?.name : null, icon: 'stethoscope' },
  { label: t('profile.about'), value: props.row.about, icon: 'notebook-pen' },
])

const form = useForm({ to: () => adminApi.review(props.kind, props.row.id), initial: () => ({ decision: 'approved', note: '' }), required: ['decision'] })
async function decide(decision: 'approved' | 'rejected') {
  form.change('decision', decision)
  const good = decision === 'approved'
  if (!await form.submit({ title: t(good ? 'admin.approve_ask' : 'admin.reject_ask', { name: name.value }), body: t('admin.review_body'), yes: t(good ? 'admin.approve_yes' : 'admin.reject_yes'), icon: good ? 'badge-check' : 'circle-x', tone: good ? 'mint' : 'red' })) return
  emit('saved')
}
</script>

<template>
  <UiFacts :facts="facts" />
  <UiPaper
    :file="row.license"
    :label="$t('admin.license_photo')"
    :none="$t('admin.no_license')"
  />
  <UiForm :form="form">
    <UiArea
      name="note"
      :rows="2"
      :length="300"
      :label="$t('admin.note')"
      :placeholder="$t('admin.note_hint')"
    />
    <div class="grid grid-cols-2 gap-2">
      <UiButton
        v-if="row.status !== 'approved'"
        tone="mint"
        icon="badge-check"
        @click="decide('approved')"
      >
        {{ $t('admin.approve') }}
      </UiButton>
      <UiButton
        v-if="row.status !== 'rejected'"
        tone="line"
        icon="circle-x"
        class="text-red"
        :disabled="!form.values.note.trim()"
        @click="decide('rejected')"
      >
        {{ $t('admin.reject') }}
      </UiButton>
    </div>
  </UiForm>
</template>
