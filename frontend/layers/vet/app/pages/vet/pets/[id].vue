<script setup lang="ts">
import type { MedicalRecord } from '#layers/core/shared/types/pets'

definePageMeta({ needs: 'medical.sign' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { weight } = useFormat()
const { data: pet, loading, error, refresh } = useQuery(() => vetApi.pet(id), { client: true })
const records = useList(() => vetApi.records(id), { client: true, query: () => ({ per_page: 8 }) })

const TABS = [['records', 'syringe'], ['about', 'id-card']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`vet.${key}`) })))
const facts = computed(() => pet.value
  ? [
      { label: t('pet.weight'), value: weight(pet.value.weight_kg), icon: 'weight' },
      { label: t('vet.chip'), value: pet.value.microchip_number, icon: 'scan-line', ltr: true },
      { label: t('vet.blood'), value: pet.value.blood_type, icon: 'droplet', ltr: true },
      { label: t('pet.allergies'), value: pet.value.allergies, icon: 'wheat-off' },
      { label: t('pet.chronic'), value: pet.value.chronic_conditions, icon: 'activity' },
      { label: t('pet.food'), value: pet.value.dietary_notes, icon: 'bone' },
      { label: t('pet.temperament'), value: pet.value.temperament, icon: 'smile' },
      { label: t('pet.marks'), value: pet.value.distinctive_marks, icon: 'sparkle' },
      { label: t('vet.emergency'), value: pet.value.emergency_instructions, icon: 'shield-alert' },
    ]
  : [])

const viewing = shallowRef<MedicalRecord | null>(null)
const writing = shallowRef<{ amends: MedicalRecord | null } | null>(null)
const confirming = ref(false)

function amend(record: MedicalRecord) {
  viewing.value = null
  writing.value = { amends: record }
}
const changed = () => Promise.all([refresh(), records.refresh()])
usePageSeo(() => ({ title: pet.value?.name ?? t('nav.vet_area'), hidden: true }))
</script>

<template>
  <UiEmpty
    v-if="error && [403, 404].includes(error.status)"
    icon="lock"
    :title="$t('vet.closed')"
    :body="$t('vet.closed_body')"
  >
    <UiButton
      to="/vet/open"
      icon="key-round"
    >
      {{ $t('vet.open_file') }}
    </UiButton>
  </UiEmpty>
  <UiAsync
    v-else
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="pet">
      <PetPassport
        :pet="pet"
        heading="h1"
        eager
        :facts="[{ label: $t('pet.weight'), value: weight(pet.weight_kg) }]"
      >
        <PetStrip
          :icon="pet.allergies ? 'triangle-alert' : 'stethoscope'"
          :title="pet.allergies ? $t('vet.allergic', { to: pet.allergies }) : $t('vet.visit_open')"
          :sub="pet.owner ? $t('vet.owner', { name: pet.owner.name }) : undefined"
        />
      </PetPassport>
      <div class="flex flex-wrap gap-2.5">
        <UiButton
          size="lg"
          icon="shield-check"
          class="flex-1 md:flex-none"
          @click="writing = { amends: null }"
        >
          {{ $t('vet.seal_new') }}
        </UiButton>
        <UiButton
          v-if="!pet.is_age_verified"
          size="lg"
          tone="soft"
          icon="cake"
          class="flex-1 md:flex-none"
          @click="confirming = true"
        >
          {{ $t('vet.confirm_age') }}
        </UiButton>
      </div>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="pet.name"
        />
        <UiFacts
          v-if="tab === 'about'"
          :facts="facts"
        />
        <UiAsync
          v-else
          :loading="records.loading.value"
          :error="records.error.value"
          :empty="records.empty.value"
          icon="syringe"
          :title="$t('record.none')"
          @retry="records.refresh"
        >
          <UiRows>
            <RecordLine
              v-for="record in records.items.value"
              :key="record.id"
              :record="record"
              @open="viewing = record"
            />
          </UiRows>
          <UiPager :pager="records.pager" />
        </UiAsync>
      </UiPanel>
      <RecordView
        v-if="viewing"
        :model-value="true"
        :record="viewing"
        @update:model-value="viewing = null"
      >
        <UiButton
          v-if="viewing.sealed"
          tone="soft"
          icon="pencil"
          @click="amend(viewing)"
        >
          {{ $t('record.amend') }}
        </UiButton>
      </RecordView>
      <RecordForm
        v-if="writing"
        :model-value="true"
        by="vet"
        :to="vetApi.seal(id)"
        :species-id="pet.species.id"
        :amends="writing.amends"
        @update:model-value="writing = null"
        @saved="changed"
      />
      <VetAgeForm
        v-if="confirming"
        v-model="confirming"
        :pet="pet"
        @saved="refresh"
      />
    </template>
  </UiAsync>
</template>
