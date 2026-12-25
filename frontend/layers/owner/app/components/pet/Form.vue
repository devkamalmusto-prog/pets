<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

/** Adding a pet and editing one: the same three short steps. */
const props = defineProps<{ pet?: Pet | null, organizationId?: string }>()
const { t } = useI18n()
const localePath = useLocalePath()
const { me } = useSession()
const { options: species } = useOptions(() => 'species')

const pet = props.pet
const form = useForm({
  to: () => pet ? ownerApi.pet(pet.id) : ownerApi.create,
  method: pet ? 'patch' : 'post',
  initial: () => ({
    name: pet?.name ?? '',
    species_id: pet?.species.id ?? null as string | null,
    breed_id: pet?.breed_id ?? null as string | null,
    photo_id: pet?.photo?.id ?? null as string | null,
    gender: pet?.gender ?? null as string | null,
    birth_date: pet?.birth_date ?? '',
    is_birth_estimated: pet?.is_birth_estimated ?? false,
    color: pet?.color ?? '',
    coat_type: pet?.coat_type ?? '',
    weight_kg: pet?.weight_kg ?? null as number | null,
    microchip_number: pet?.microchip_number ?? '',
    passport_number: pet?.passport_number ?? '',
    blood_type: pet?.blood_type ?? '',
    is_neutered: pet?.is_neutered ?? null as boolean | null,
    distinctive_marks: pet?.distinctive_marks ?? '',
    ...addressFields(pet?.address ?? me.value?.address),
    temperament: pet?.temperament ?? '',
    allergies: pet?.allergies ?? '',
    chronic_conditions: pet?.chronic_conditions ?? '',
    dietary_notes: pet?.dietary_notes ?? '',
    emergency_instructions: pet?.emergency_instructions ?? '',
    is_public: pet?.is_public ?? true,
  }),
  required: ['name', 'species_id'],
  shape: ({ address: _street, location: _spot, ...values }) => ({ ...values, ...(pet ? {} : { organization_id: props.organizationId }) }),
})
const { values } = form

const step = useTab(() => ['1', '2', '3'] as const, 'step')
const at = computed(() => Number(step.value) - 1)
const steps = computed(() => [{ label: t('owner.form.who'), icon: 'paw-print' }, { label: t('owner.form.identity'), icon: 'id-card' }, { label: t('owner.form.care'), icon: 'hand-heart' }])
const FIELDS = [
  ['name', 'species_id', 'breed_id', 'photo_id'],
  ['gender', 'birth_date', 'color', 'coat_type', 'weight_kg', 'microchip_number', 'passport_number', 'blood_type', 'distinctive_marks'],
  ['governorate_id', 'city_id', 'district', 'allergies', 'chronic_conditions', 'dietary_notes', 'temperament', 'emergency_instructions'],
]
const open = computed(() => form.stepReady(FIELDS[at.value]!))
// A reload in the middle starts again from the first step, where the required fields are.
onMounted(() => !pet && at.value > 0 && !values.name && (step.value = '1'))
watch(() => values.species_id, () => values.breed_id && form.change('breed_id', null))

const go = (to: number) => step.value = String(to + 1) as typeof step.value
async function next() {
  if (at.value < 2) return go(at.value + 1)
  const answer = await form.submit({ title: t(pet ? 'owner.form.edit_ask' : 'owner.form.add_ask', { name: values.name }), yes: t(pet ? 'common.yes_save' : 'common.yes_add'), icon: 'paw-print' })
  if (answer) await navigateTo(localePath(`/app/pets/${answer.data.id}`))
}
</script>

<template>
  <UiPanel>
    <UiSteps
      :steps="steps"
      :at="at"
    />
    <UiForm
      :form="form"
      @submit="next"
    >
      <template v-if="at === 0">
        <UiChoice
          name="species_id"
          :columns="3"
          :wide="Math.min(9, species.length)"
          :label="$t('filters.species')"
          :choices="species.map(row => ({ value: row.value, label: row.label, icon: row.icon ?? 'paw-print' }))"
        />
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiText
            name="name"
            icon="paw-print"
            :length="40"
            :label="$t('owner.form.name')"
            :placeholder="$t('owner.form.name_hint')"
          />
          <UiSelect
            name="breed_id"
            list="breeds"
            icon="dna"
            needs-parent
            :parent="values.species_id"
            :label="$t('filters.breed')"
            :placeholder="values.species_id ? undefined : $t('owner.form.species_first')"
          />
        </div>
        <UiPhoto
          name="photo_id"
          collection="pet"
          :current="pet?.photo"
          :label="$t('owner.form.photo')"
        />
      </template>
      <template v-else-if="at === 1">
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2 lg:grid-cols-3">
          <UiChoice
            name="gender"
            small
            :columns="2"
            :label="$t('pet.gender')"
            :choices="choicesOf(GENDER_ICONS, key => $t(`pet.${key}`))"
          />
          <UiText
            name="birth_date"
            type="date"
            :icon="pet?.is_age_verified ? 'lock' : 'cake'"
            :max="dayFrom()"
            :disabled="pet?.is_age_verified"
            :label="$t('owner.form.birth')"
            :hint="pet?.is_age_verified ? $t('owner.form.birth_locked') : undefined"
          />
          <UiText
            name="weight_kg"
            type="number"
            mode="decimal"
            icon="weight"
            ltr
            :label="$t('record.weight')"
          />
          <UiText
            name="microchip_number"
            icon="scan-line"
            mode="numeric"
            ltr
            :length="15"
            :label="$t('owner.form.chip')"
            :hint="$t('owner.form.chip_hint')"
          />
          <UiText
            name="passport_number"
            icon="book-open"
            ltr
            :length="40"
            :label="$t('owner.form.passport')"
          />
          <UiText
            name="blood_type"
            icon="droplet"
            ltr
            :length="20"
            :label="$t('owner.form.blood')"
          />
          <UiText
            name="color"
            icon="palette"
            :length="60"
            :label="$t('pet.color')"
          />
          <UiText
            name="coat_type"
            icon="feather"
            :length="60"
            :label="$t('pet.coat')"
          />
          <UiText
            name="distinctive_marks"
            icon="sparkle"
            :length="300"
            :label="$t('pet.marks')"
          />
        </div>
        <div class="grid gap-3 md:grid-cols-2">
          <UiToggle
            v-if="!pet?.is_age_verified"
            name="is_birth_estimated"
            icon="cake"
            :label="$t('owner.form.estimated')"
          />
          <UiToggle
            name="is_neutered"
            icon="scissors"
            :label="$t('pet.neutered')"
          />
        </div>
      </template>
      <template v-else>
        <UiPlace :street="false" />
        <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
          <UiText
            name="allergies"
            icon="wheat-off"
            :length="500"
            :label="$t('pet.allergies')"
          />
          <UiText
            name="chronic_conditions"
            icon="activity"
            :length="500"
            :label="$t('pet.chronic')"
          />
          <UiText
            name="dietary_notes"
            icon="bone"
            :length="500"
            :label="$t('pet.food')"
          />
          <UiText
            name="temperament"
            icon="smile"
            :length="300"
            :label="$t('pet.temperament')"
          />
        </div>
        <UiText
          name="emergency_instructions"
          icon="shield-alert"
          :length="500"
          :label="$t('owner.form.emergency')"
          :hint="$t('owner.form.emergency_hint')"
        />
        <UiToggle
          name="is_public"
          icon="globe"
          :label="$t('owner.form.public')"
          :hint="$t('owner.form.public_hint')"
        />
      </template>
      <div class="flex gap-2">
        <UiButton
          v-if="at > 0"
          tone="line"
          size="lg"
          @click="go(at - 1)"
        >
          {{ $t('common.back') }}
        </UiButton>
        <UiButton
          type="submit"
          size="lg"
          class="flex-1 md:ms-auto md:min-w-60 md:flex-none"
          :icon="at === 2 ? 'check' : undefined"
          :disabled="at === 2 ? !form.ready.value : !open"
        >
          {{ $t(at === 2 ? 'common.save' : 'common.next') }}
        </UiButton>
      </div>
    </UiForm>
  </UiPanel>
</template>
