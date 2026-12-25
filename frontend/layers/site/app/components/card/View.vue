<script setup lang="ts">
import type { PetCard } from '#layers/core/shared/types/pets'

/** The public card: who this pet is, its health as the owner allows, and its posts. */
const props = defineProps<{ card: PetCard }>()
const { t } = useI18n()
const { age, area, date } = useFormat()

const TABS = [['about', 'id-card'], ['health', 'syringe'], ['family', 'network'], ['posts', 'message-circle-heart']] as const
const hasFamily = computed(() => !!props.card.family && Object.keys(props.card.family.ancestors).length + props.card.family.siblings.length + props.card.family.offspring.length > 0)
const shown = computed(() => TABS.filter(([key]) => key === 'health' ? props.card.health : key === 'family' ? hasFamily.value : true))
const tab = useTab(() => shown.value.map(([key]) => key))
const tabs = computed(() => shown.value.map(([key, icon]) => ({ key, icon, label: t(`profile.${key}`) })))

const facts = computed(() => [
  { label: t('pet.age'), value: age(props.card.birth_date, props.card.is_birth_estimated), icon: 'cake' },
  { label: t('pet.color'), value: props.card.color, icon: 'palette' },
  { label: t('pet.coat'), value: props.card.coat_type, icon: 'feather' },
  { label: t('pet.neutered'), value: props.card.is_neutered === null ? null : t(props.card.is_neutered ? 'pet.yes' : 'pet.no'), icon: 'scissors' },
  { label: t('pet.marks'), value: props.card.distinctive_marks, icon: 'fingerprint-pattern' },
  { label: t('pet.temperament'), value: props.card.temperament, icon: 'smile' },
  { label: t('profile.area'), value: area(props.card.address), icon: 'map-pin' },
])
const health = computed(() => [
  { label: t('pet.allergies'), value: props.card.allergies, icon: 'wheat-off' },
  { label: t('pet.chronic'), value: props.card.chronic_conditions, icon: 'activity' },
  { label: t('pet.food'), value: props.card.dietary_notes, icon: 'bone' },
  { label: t('pet.vet'), value: props.card.health?.doctor?.name, icon: 'stethoscope' },
])
</script>

<template>
  <PetPassport
    :pet="card"
    :code="card.url"
    :look="card.look"
    heading="h1"
    eager
    :facts="[{ label: $t('pet.code'), value: card.code, ltr: true }]"
  >
    <PetStrip
      v-if="card.alert"
      icon="siren"
      :title="$t('card.lost_strip')"
      :sub="card.alert.area"
    >
      <UiButton
        :to="`/lost/${card.alert.id}`"
        tone="light"
        size="sm"
        class="text-red"
      >
        {{ $t('card.help') }}
      </UiButton>
    </PetStrip>
    <PetStrip
      v-else-if="card.status === 'for_adoption'"
      icon="house-heart"
      :title="$t('adopt.strip', { name: card.name })"
      :sub="$t('adopt.free')"
    >
      <UiButton
        tone="mint"
        size="sm"
        :to="`/app/adopt/${card.slug}`"
      >
        {{ $t('adopt.ask') }}
      </UiButton>
    </PetStrip>
  </PetPassport>
  <PetContacts
    v-if="card.status === 'lost'"
    :card="card"
  />
  <div class="flex flex-wrap items-center gap-2">
    <SocialPersonLine
      v-if="card.owner"
      class="me-auto"
      :name="card.owner.name"
      :avatar="card.owner.avatar"
      :icon="card.owner.type === 'organization' ? 'building-2' : 'user'"
      :to="card.owner.type === 'organization' ? `/directory/${card.owner.slug}` : `/people/${card.owner.slug}`"
      :sub="$t(card.owner.type === 'organization' ? 'card.kept_by' : 'card.owned_by')"
    />
    <SocialMessageButton
      v-if="card.owner && card.status !== 'lost'"
      :person-id="card.owner.type === 'person' ? card.owner.id : undefined"
      :organization-id="card.owner.type === 'organization' ? card.owner.id : undefined"
      :name="card.owner.name"
    />
    <SocialFollowButton
      :id="card.id"
      type="pet"
      :name="card.name"
    />
    <SocialShareButton :title="card.name" />
  </div>
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="card.name"
    />
    <UiFacts
      v-if="tab === 'about'"
      :facts="facts"
    />
    <template v-else-if="tab === 'health'">
      <UiFacts :facts="health" />
      <UiRows v-if="card.health?.vaccines.length">
        <UiRow
          v-for="vaccine in card.health.vaccines"
          :key="vaccine.title + vaccine.recorded_on"
          icon="syringe"
          :title="vaccine.title"
          :when="date(vaccine.recorded_on)"
        >
          <template #state>
            <UiTag
              v-if="vaccine.sealed"
              tone="mint"
              icon="shield-check"
            >
              {{ $t('card.sealed') }}
            </UiTag>
          </template>
        </UiRow>
      </UiRows>
      <UiEmpty
        v-else
        icon="syringe"
        :title="$t('card.no_vaccines')"
      />
    </template>
    <FamilyTree
      v-else-if="tab === 'family' && card.family"
      :chart="card.family"
      :pet="{ ...card, icon: card.species.icon }"
    />
    <SocialPostList
      v-else
      :query="{ pet: card.slug }"
    />
  </UiPanel>
</template>
