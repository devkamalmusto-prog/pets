<script setup lang="ts">
import type { GeoPoint } from '#layers/core/shared/types/api'
import type { LostAlert } from '#layers/core/shared/types/pets'

/** Anyone may tell the owner where they saw the pet. No account is needed. */
const props = defineProps<{ alert: LostAlert }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()

const form = useForm({
  to: () => openApi.sighting(props.alert.id),
  initial: () => ({ location: null as GeoPoint | null, seen_at: minuteNow(), phone: '', note: '', attachments: [] as string[] }),
  required: ['location', 'seen_at'],
  shape: values => ({ ...values, seen_at: fromMinute(values.seen_at) }),
})

async function send() {
  if (await form.submit({ title: t('lost.sighting_ask'), body: t('lost.sighting_body'), yes: t('common.yes_send'), icon: 'map-pin' })) emit('saved')
}
</script>

<template>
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
        :max="minuteNow()"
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
    <UiActions
      icon="send"
      :ready="form.ready.value"
      :label="$t('common.send')"
    />
  </UiForm>
</template>
