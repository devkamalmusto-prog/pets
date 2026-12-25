<script setup lang="ts">
import type { ManagedOrganization, ManagedVet } from '#layers/core/shared/types/directory'

const props = defineProps<{ row: ManagedOrganization | ManagedVet, kind: 'organizations' | 'vets' }>()
const open = defineModel<boolean>({ required: true })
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
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    wide
    :title="name"
  >
    <UiFacts :facts="facts" />
    <a
      v-if="row.license"
      :href="row.license.url"
      target="_blank"
      rel="noopener"
      class="block overflow-hidden rounded-tile bg-page"
    >
      <img
        v-if="row.license.mime.startsWith('image/')"
        :src="row.license.url"
        :alt="$t('admin.license_photo')"
        class="max-h-72 w-full object-contain"
      >
      <span
        v-else
        class="flex items-center gap-3 p-4 font-bold text-brand"
      ><UiIcon
        name="file-text"
        :size="38"
      />{{ $t('admin.license_photo') }}</span>
    </a>
    <p
      v-else
      class="rounded-tile bg-amber-well p-4 font-bold text-amber-ink"
    >
      {{ $t('admin.no_license') }}
    </p>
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
  </UiDialog>
</template>
