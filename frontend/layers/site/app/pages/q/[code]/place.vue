<script setup lang="ts">
import type { GeoPoint } from '#layers/core/shared/types/api'

/** The finder shows where the pet is. The spot is found first, then checked by the finder. */
definePageMeta({ layout: 'bare' })
const code = String(useRoute().params.code)
const { t } = useI18n()
const { data: card, loading, error, refresh } = useQuery(() => openApi.scan(code), { vital: true })
const form = useForm({ to: () => openApi.ping(code), initial: () => ({ location: null as GeoPoint | null, phone: '', note: '' }), required: ['location'] })
const { find } = useHere()
onMounted(async () => {
  const here = await find(true)
  if (here && !form.values.location) form.change('location', here)
})
const leave = useLeave()
async function send() {
  if (await form.submit({ title: t('scan.send_ask'), body: t('scan.send_body'), yes: t('common.yes_send'), icon: 'map-pin' })) await leave(`/q/${code}`)
}
usePageSeo(() => ({ title: t('scan.send_place'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="card"
      icon="map-pin"
      :back="`/q/${code}`"
      :title="$t('scan.send_place')"
      :sub="$t('scan.place_sub', { name: card.name })"
    >
      <UiForm
        :form="form"
        @submit="send"
      >
        <UiPin
          name="location"
          :center="card.alert?.location"
          :label="$t('scan.where')"
        />
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiText
            name="phone"
            type="tel"
            icon="phone"
            autocomplete="tel"
            :label="$t('lost.your_phone')"
          />
          <UiText
            name="note"
            icon="notebook-pen"
            :length="300"
            :label="$t('lost.notes')"
          />
        </div>
        <UiActions
          icon="send"
          tone="mint"
          :ready="form.ready.value"
          :label="$t('common.send')"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
