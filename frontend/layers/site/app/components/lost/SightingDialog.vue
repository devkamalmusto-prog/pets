<script setup lang="ts">
import type { GeoPoint } from '#layers/core/shared/types/api'
import type { LostAlert } from '#layers/core/shared/types/pets'

/** Anyone may tell the owner where they saw the pet. No account is needed. */
const props = defineProps<{ alert: LostAlert }>()
const open = defineModel<boolean>({ required: true })
const { t } = useI18n()

const localNow = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60_000).toISOString().slice(0, 16)
const form = useForm({
  to: () => openApi.sighting(props.alert.id),
  initial: () => ({ location: null as GeoPoint | null, seen_at: localNow(), phone: '', note: '', attachments: [] as string[] }),
  required: ['location', 'seen_at'],
  shape: values => ({ ...values, seen_at: values.seen_at ? new Date(values.seen_at).toISOString() : null }),
})

async function send() {
  if (await form.submit({ title: t('lost.sighting_ask'), body: t('lost.sighting_body'), yes: t('common.yes_send'), icon: 'map-pin' })) open.value = false
}
</script>

<template>
  <UiDialog
    v-model="open"
    wide
    :title="$t('lost.i_saw')"
  >
    <UiForm
      :form="form"
      @submit="send"
    >
      <UiPin
        name="location"
        :center="alert.address.location"
        :label="$t('lost.where_seen')"
      />
      <div class="grid gap-x-4 md:grid-cols-2">
        <UiText
          name="seen_at"
          type="datetime-local"
          icon="clock"
          :label="$t('lost.when_seen')"
          :max="localNow()"
        />
        <UiText
          name="phone"
          type="tel"
          icon="phone"
          autocomplete="tel"
          :label="$t('lost.your_phone')"
        />
      </div>
      <UiArea
        name="note"
        :rows="2"
        :length="300"
        :label="$t('lost.notes')"
      />
      <UiFiles
        name="attachments"
        collection="sighting"
        :max="3"
        :label="$t('social.photos')"
      />
      <UiButton
        type="submit"
        icon="send"
        :disabled="!form.ready.value"
      >
        {{ $t('common.send') }}
      </UiButton>
    </UiForm>
  </UiDialog>
</template>
