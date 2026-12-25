<script setup lang="ts">
import type { GeoPoint } from '#layers/core/shared/types/api'

/** What opens when someone scans the tag. The way to help comes before anything else. */
definePageMeta({ layout: 'bare' })
const code = String(useRoute().params.code)
const { t } = useI18n()
const { data: card, loading, error, refresh } = useQuery(() => openApi.scan(code), { vital: true })
const telling = ref(false)

const form = useForm({ to: () => openApi.ping(code), initial: () => ({ location: null as GeoPoint | null, phone: '', note: '' }), required: ['location'] })
const { find, finding } = useHere()

/** One tap: find the spot, then let the finder check it before it is sent. */
async function tell() {
  const here = await find()
  if (here) form.change('location', here)
  telling.value = true
}
async function send() {
  if (await form.submit({ title: t('scan.send_ask'), body: t('scan.send_body'), yes: t('common.yes_send'), icon: 'map-pin' })) telling.value = false
}

const facts = computed(() => card.value
  ? [
      { label: t('lost.approach'), value: card.value.emergency_instructions, icon: 'hand-heart' },
      { label: t('pet.allergies'), value: card.value.allergies, icon: 'wheat-off' },
      { label: t('pet.chronic'), value: card.value.chronic_conditions, icon: 'activity' },
      { label: t('pet.vet'), value: card.value.health?.doctor?.name, icon: 'stethoscope' },
      { label: t('lost.reward'), value: card.value.alert?.reward, icon: 'gift' },
      { label: t('lost.notes'), value: card.value.alert?.notes, icon: 'notebook-pen' },
    ]
  : [])
usePageSeo(() => card.value && { title: card.value.name, hidden: true, image: card.value.photo?.url })
</script>

<template>
  <div class="mx-auto flex w-full max-w-3xl flex-col gap-4">
    <ShellLogo class="self-center" />
    <UiAsync
      :loading="loading"
      :error="error"
      :rows="4"
      @retry="refresh"
    >
      <template v-if="card">
        <PetPassport
          :pet="card"
          heading="h1"
          eager
          :facts="[{ label: $t('pet.code'), value: card.code, ltr: true }]"
        >
          <PetStrip
            :icon="card.alert ? 'siren' : 'paw-print'"
            :title="$t(card.alert ? 'scan.lost' : 'scan.found', { name: card.name })"
            :sub="$t(card.alert ? 'scan.lost_sub' : 'scan.found_sub')"
          />
        </PetPassport>
        <div class="grid gap-2.5 sm:grid-cols-2">
          <UiButton
            v-if="card.phone"
            :to="`tel:${card.phone}`"
            size="lg"
            :tone="card.alert ? 'red' : 'brand'"
            icon="phone"
            class="min-h-18 text-xl"
          >
            {{ $t('scan.call') }}
          </UiButton>
          <UiButton
            size="lg"
            tone="mint"
            icon="map-pin"
            class="min-h-18 text-xl"
            :busy="finding"
            :class="{ 'sm:col-span-2': !card.phone }"
            @click="tell"
          >
            {{ $t('scan.send_place') }}
          </UiButton>
        </div>
        <UiPanel v-if="facts.some(fact => fact.value)">
          <UiFacts :facts="facts" />
        </UiPanel>
        <UiButton
          v-if="card.is_public"
          :to="`/pets/${card.slug}`"
          tone="soft"
          icon="id-card"
        >
          {{ $t('scan.full_card') }}
        </UiButton>
        <UiDialog
          v-model="telling"
          :title="$t('scan.send_place')"
        >
          <UiForm
            :form="form"
            @submit="send"
          >
            <UiPin
              name="location"
              :center="card.alert?.location"
              :label="$t('lost.where_seen')"
            />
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
    </UiAsync>
  </div>
</template>
