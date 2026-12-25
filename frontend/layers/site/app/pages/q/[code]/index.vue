<script setup lang="ts">
/** What opens when someone scans the tag. The way to help comes before anything else. */
definePageMeta({ layout: 'bare' })
const code = String(useRoute().params.code)
const { t } = useI18n()
const { age, date } = useFormat()
const { can } = useSession()
const { data: card, loading, error, refresh } = useQuery(() => openApi.scan(code), { vital: true })

const TABS = [['help', 'hand-heart'], ['health', 'syringe'], ['family', 'network']] as const
const facts = computed(() => card.value
  ? {
      help: [
        { label: t('lost.approach'), value: card.value.emergency_instructions, icon: 'hand-heart' },
        { label: t('pet.allergies'), value: card.value.allergies, icon: 'wheat-off' },
        { label: t('pet.chronic'), value: card.value.chronic_conditions, icon: 'activity' },
        { label: t('pet.vet'), value: card.value.health?.doctor?.name, icon: 'stethoscope' },
        { label: t('lost.reward'), value: card.value.alert?.reward, icon: 'gift' },
        { label: t('lost.notes'), value: card.value.alert?.notes, icon: 'notebook-pen' },
        { label: t('pet.temperament'), value: card.value.temperament, icon: 'smile' },
        { label: t('pet.marks'), value: card.value.distinctive_marks, icon: 'fingerprint-pattern' },
      ],
    }
  : null)
const hasFamily = computed(() => !!card.value?.family && Object.keys(card.value.family.ancestors).length + card.value.family.siblings.length + card.value.family.offspring.length > 0)
const shown = computed(() => TABS.filter(([key]) => key === 'help' ? facts.value?.help.some(fact => fact.value) : key === 'health' ? !!card.value?.health?.vaccines.length : hasFamily.value))
const tab = useTab(() => shown.value.map(([key]) => key))
const tabs = computed(() => shown.value.map(([key, icon]) => ({ key, icon, label: t(`scan.tab.${key}`) })))
const about = computed(() => card.value ? [card.value.breed ?? card.value.species.name, card.value.gender && t(`pet.${card.value.gender}`), age(card.value.birth_date, card.value.is_birth_estimated)].filter(Boolean) as string[] : [])
usePageSeo(() => card.value && { title: card.value.name, hidden: true, image: card.value.photo?.url })
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <div
      v-if="card"
      class="mx-auto grid w-full max-w-5xl gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:items-start lg:gap-6"
    >
      <section
        class="relative isolate flex min-h-[25rem] flex-col justify-end overflow-hidden rounded-panel text-white lg:sticky lg:top-6 lg:min-h-[41rem]"
        :class="card.alert ? 'bg-red-2' : 'bg-brand'"
      >
        <PetPhoto
          :pet="card"
          eager
          full
          class="absolute inset-0 -z-1 size-full"
        />
        <div
          class="absolute inset-x-0 bottom-0 -z-1 h-3/4 bg-gradient-to-t to-transparent"
          :class="card.alert ? 'from-red-2 via-red-2/85' : 'from-brand via-brand/85'"
        />
        <ShellLogo
          white
          class="absolute start-4 top-4 rounded-2xl bg-black/25 px-3 py-1.5"
        />
        <div class="flex flex-col gap-2.5 p-5 md:p-7">
          <UiTag
            :tone="card.alert ? 'light' : 'solid'"
            :icon="card.alert ? 'siren' : 'paw-print'"
          >
            {{ $t(card.alert ? 'scan.is_lost' : 'scan.is_known') }}
          </UiTag>
          <h1 class="text-5xl leading-none md:text-7xl">
            {{ card.name }}
          </h1>
          <ul class="flex flex-wrap gap-2 text-[1.0625rem] font-bold">
            <li
              v-for="fact in about"
              :key="fact"
              class="rounded-full bg-white/18 px-3.5 py-1"
            >
              {{ fact }}
            </li>
          </ul>
          <p class="text-lg text-white/90">
            {{ $t(card.alert ? 'scan.lost_sub' : 'scan.found_sub') }}
          </p>
        </div>
      </section>
      <div class="flex flex-col gap-4">
        <div
          v-if="!card.alert"
          class="grid grid-cols-2 gap-2.5"
        >
          <UiButton
            v-if="card.phone"
            :to="`tel:${card.phone}`"
            class="min-h-32 flex-col gap-2 whitespace-normal! text-balance text-center text-lg/tight md:text-xl/tight"
          >
            <UiIcon
              name="phone"
              :size="48"
            />{{ $t('scan.call') }}
          </UiButton>
          <UiButton
            :to="`/q/${code}/place`"
            tone="mint"
            class="min-h-32 flex-col gap-2 whitespace-normal! text-balance text-center text-lg/tight md:text-xl/tight"
            :class="{ 'col-span-2': !card.phone }"
          >
            <UiIcon
              name="map-pin"
              :size="48"
            />{{ $t('scan.send_place') }}
          </UiButton>
        </div>
        <PetContacts
          v-if="card.alert"
          :card="card"
        />
        <SocialPersonLine
          v-else-if="card.owner"
          class="rounded-tile bg-card p-3.5 line-inset"
          :name="card.owner.name"
          :avatar="card.owner.avatar"
          :icon="card.owner.type === 'organization' ? 'building-2' : 'user'"
          :to="card.owner.type === 'organization' ? `/directory/${card.owner.slug}` : `/people/${card.owner.slug}`"
          :sub="$t(card.owner.type === 'organization' ? 'card.kept_by' : 'card.owned_by')"
        />
        <UiPanel v-if="tabs.length">
          <UiTabs
            v-if="tabs.length > 1"
            v-model="tab"
            :tabs="tabs"
            :label="card.name"
          />
          <UiFacts
            v-if="tab === 'help'"
            :facts="facts!.help"
          />
          <UiRows v-else-if="tab === 'health'">
            <UiRow
              v-for="vaccine in card.health?.vaccines"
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
          <FamilyTree
            v-else-if="card.family"
            :chart="card.family"
            :pet="{ ...card, icon: card.species.icon }"
          />
        </UiPanel>
        <div class="grid gap-2.5 sm:grid-cols-2">
          <UiButton
            v-if="card.is_public"
            :to="`/pets/${card.slug}`"
            tone="soft"
            size="lg"
            icon="id-card"
          >
            {{ $t('scan.full_card') }}
          </UiButton>
          <UiButton
            :to="`/vet/open?code=${code}`"
            tone="line"
            size="lg"
            icon="stethoscope"
            :class="{ 'sm:col-span-2': !card.is_public }"
          >
            {{ $t(can('medical.sign') ? 'scan.open_file' : 'scan.i_am_vet') }}
          </UiButton>
        </div>
      </div>
    </div>
  </UiAsync>
</template>
