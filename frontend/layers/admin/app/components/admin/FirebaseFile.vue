<script setup lang="ts">
import type { Form } from '../../../../core/app/composables/useForm'
import type { ChannelValues } from '#layers/admin/shared/types/messaging'

/** Takes the files Firebase gives. The server's key goes to the API encrypted and never comes back. */
const props = defineProps<{ form: Form, saved: ChannelValues }>()
const { t } = useI18n()

const wrong = ref(false)
const fresh = computed(() => !!props.form.values.service_account)
const refused = computed(() => props.form.status('service_account'))
const facts = computed(() => [
  { label: t('messaging.project'), value: props.saved.project_id as string | null, icon: 'package', ltr: true },
  { label: t('messaging.account'), value: props.saved.client_email as string | null, icon: 'at-sign', ltr: true },
])

async function read(event: Event) {
  const input = event.target as HTMLInputElement
  const found = readFirebaseFile(await input.files?.[0]?.text() ?? '')
  input.value = ''
  wrong.value = !found
  for (const [name, value] of Object.entries(found ?? {})) props.form.change(name, value)
}
</script>

<template>
  <div class="flex flex-col gap-3">
    <label
      class="relative flex min-h-24 cursor-pointer items-center gap-4 rounded-tile border-2 border-dashed p-4 focus-within:outline-3 focus-within:outline-mint"
      :class="fresh ? 'border-mint bg-mint-well text-mint-ink' : 'border-edge bg-page text-brand hover:border-brand'"
    >
      <UiIcon
        :name="fresh ? 'circle-check' : 'file-key'"
        :size="42"
        class="shrink-0"
      />
      <span>
        <b class="block text-lg leading-snug">{{ $t(fresh ? 'messaging.file_ready' : saved.project_id ? 'messaging.file_replace' : 'messaging.file_add') }}</b>
        <small class="text-sm">{{ $t('messaging.file_hint') }}</small>
      </span>
      <input
        type="file"
        accept="application/json,.json"
        class="absolute inset-0 size-full cursor-pointer opacity-0"
        :aria-label="$t('messaging.file_add')"
        @change="read"
      >
    </label>
    <p
      v-if="wrong || refused.state === 'bad'"
      role="alert"
      class="font-bold text-red"
    >
      {{ wrong ? $t('messaging.file_wrong') : refused.message }}
    </p>
    <UiFacts
      v-if="saved.project_id"
      :facts="facts"
    />
  </div>
</template>
