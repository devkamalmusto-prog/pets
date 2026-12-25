<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { weight } = useFormat()
const { data: pet, loading, error, refresh } = useQuery(() => vetApi.pet(id), { client: true })
const base = `/vet/pets/${id}`
const records = useList(() => careApi('vet', id).records, { client: true, query: () => ({ per_page: 8 }) })

const TABS = [['records', 'syringe'], ['visits', 'calendar-clock'], ['medicines', 'pill'], ['about', 'id-card']] as const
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

usePageSeo(() => ({ title: pet.value?.name ?? t('nav.vet_area'), hidden: true }))
</script>

<template>
  <VetClosed v-if="error && [403, 404].includes(error.status)" />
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
          :to="`${base}/records/new`"
        >
          {{ $t('vet.seal_new') }}
        </UiButton>
        <UiButton
          size="lg"
          tone="mint"
          icon="calendar-plus"
          class="flex-1 md:flex-none"
          :to="`${base}/visits/new`"
        >
          {{ $t('visit.next') }}
        </UiButton>
        <UiButton
          size="lg"
          tone="soft"
          icon="pill"
          class="flex-1 md:flex-none"
          :to="`${base}/medicines/new`"
        >
          {{ $t('medicine.new') }}
        </UiButton>
        <UiButton
          v-if="!pet.is_age_verified"
          size="lg"
          tone="soft"
          icon="cake"
          class="flex-1 md:flex-none"
          :to="`${base}/age`"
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
        <CareVisits
          v-else-if="tab === 'visits'"
          by="vet"
          :pet-id="id"
          :base="base"
        />
        <CareMedicines
          v-else-if="tab === 'medicines'"
          by="vet"
          :pet-id="id"
          :base="base"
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
              :to="`${base}/records/${record.id}`"
            />
          </UiRows>
          <UiPager :pager="records.pager" />
        </UiAsync>
      </UiPanel>
    </template>
  </UiAsync>
</template>
