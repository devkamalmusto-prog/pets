<script setup lang="ts">
import type { Option } from '#layers/core/shared/types/api'

type Choice = 'gender' | 'age' | 'rating' | 'period' | 'comfort' | 'mark' | 'sort'
type Flag = 'emergency' | 'verified' | 'open_now' | 'bookable' | 'photos' | 'seeks_mate' | 'free'
type Name = 'q' | 'governorate_id' | 'city_id' | 'species_id' | 'breed_id' | 'service_id' | 'specialty_id' | 'lat' | 'lng' | 'km' | Choice | Flag

/** One filter bar for every list. A row on wide screens, opened in place by one button on phones. */
const props = defineProps<{
  filters: Partial<Record<Name, string>>
  active: number
  placeholder?: string
  /** The orders this list can take. */
  sorts?: string[]
  /** The marks this list can be narrowed by, as options. */
  marks?: Option[]
}>()
defineEmits<{ clear: [] }>()

const has = (name: Name) => name in props.filters
const { t } = useI18n()
const open = ref(false)
const term = ref(props.filters.q ?? '')
const { find, finding } = useHere()
const filters = props.filters

let timer: ReturnType<typeof setTimeout>
watch(term, (now) => {
  clearTimeout(timer)
  timer = setTimeout(() => filters.q = now.trim(), 350)
})
watch(() => filters.q, now => term.value = now ?? '')
watch(() => filters.governorate_id, () => has('city_id') && (filters.city_id = ''))
watch(() => filters.species_id, () => has('breed_id') && (filters.breed_id = ''))

const near = computed(() => !!filters.lat)
async function nearMe() {
  const at = near.value ? null : await find()
  Object.assign(filters, at ? { lat: String(at.lat), lng: String(at.lng), km: '30' } : { lat: '', lng: '', km: '', ...(filters.sort === 'nearest' ? { sort: '' } : {}) })
}

const some = (name: Choice, values: readonly string[], icon: (value: string) => string) => ({ name, options: values.map(value => ({ value, label: t(`filters.${name}_of.${value}`), icon: icon(value) })) })
const SORT_ICONS: Record<string, string> = { newest: 'clock', rating: 'star', nearest: 'locate-fixed', price: 'banknote', best: 'badge-check' }
const choices = computed(() => ([
  { name: 'mark', options: props.marks ?? [], icon: 'tag' },
  { ...some('gender', ['male', 'female'], value => GENDER_ICONS[value as 'male']), icon: 'venus' },
  { ...some('age', ['young', 'adult', 'senior'], () => 'cake'), icon: 'cake' },
  { ...some('comfort', COMFORTS.map(([key]) => key), value => COMFORTS.find(([key]) => key === value)![1]), icon: 'house-heart' },
  { ...some('rating', ['4', '3', '2'], () => 'star'), icon: 'star' },
  { ...some('period', ['day', 'week', 'month', 'year'], () => 'calendar-days'), icon: 'calendar-days' },
  { ...some('sort', (props.sorts ?? []).filter(sort => sort !== 'nearest' || near.value), value => SORT_ICONS[value] ?? 'arrow-down-wide-narrow'), icon: 'arrow-down-wide-narrow' },
] as const).filter(one => has(one.name) && one.options.length))
const FLAGS: Record<Flag, string> = { emergency: 'ambulance', open_now: 'clock', bookable: 'calendar-check', verified: 'badge-check', photos: 'camera', seeks_mate: 'heart', free: 'hand-heart' }
const flags = computed(() => (Object.keys(FLAGS) as Flag[]).filter(has).map(name => ({ name, icon: FLAGS[name], label: t(`filters.${name}`) })))
</script>

<template>
  <div
    class="flex flex-col gap-2.5"
    :class="{ 'md:flex-row': !has('q') }"
  >
    <div class="flex gap-2.5">
      <UiText
        v-if="has('q')"
        v-model="term"
        type="search"
        icon="search"
        class="flex-1"
        :aria-label="placeholder"
        :placeholder="placeholder ?? $t('common.search')"
      />
      <UiButton
        v-if="has('lat')"
        size="lg"
        :tone="near ? 'mint' : 'soft'"
        :busy="finding"
        icon="locate-fixed"
        :aria-pressed="near"
        :label="$t('common.near_me')"
        @click="nearMe"
      />
      <UiButton
        size="lg"
        tone="soft"
        class="md:hidden"
        :class="{ 'flex-1': !has('q') }"
        icon="sliders-horizontal"
        :label="has('q') ? $t('common.filters') : undefined"
        :aria-expanded="open"
        @click="open = !open"
      >
        <template
          v-if="!has('q')"
          #default
        >
          {{ $t('common.filters') }}
        </template>
      </UiButton>
      <UiButton
        v-if="active"
        size="lg"
        tone="ghost"
        icon="x"
        :label="$t('common.clear_filters')"
        @click="$emit('clear')"
      />
    </div>
    <div
      class="grid gap-2.5 md:flex-1 md:grid-cols-[repeat(auto-fit,minmax(200px,1fr))]"
      :class="open ? 'max-md:rounded-panel max-md:bg-card max-md:p-3' : 'max-md:hidden'"
    >
      <UiSelect
        v-if="has('governorate_id')"
        v-model="filters.governorate_id"
        list="governorates"
        icon="map"
        :placeholder="$t('place.governorate')"
      />
      <UiSelect
        v-if="has('city_id')"
        v-model="filters.city_id"
        list="cities"
        icon="building-2"
        :parent="filters.governorate_id"
        needs-parent
        :placeholder="$t('place.city')"
      />
      <UiSelect
        v-if="has('species_id')"
        v-model="filters.species_id"
        list="species"
        icon="paw-print"
        :placeholder="$t('filters.species')"
      />
      <UiSelect
        v-if="has('breed_id')"
        v-model="filters.breed_id"
        list="breeds"
        icon="dna"
        :parent="filters.species_id"
        needs-parent
        :placeholder="$t('filters.breed')"
      />
      <UiSelect
        v-if="has('service_id')"
        v-model="filters.service_id"
        list="services"
        icon="list-checks"
        :placeholder="$t('filters.service')"
      />
      <UiSelect
        v-if="has('specialty_id')"
        v-model="filters.specialty_id"
        list="specialties"
        icon="stethoscope"
        :placeholder="$t('filters.specialty')"
      />
      <UiSelect
        v-for="one in choices"
        :key="one.name"
        v-model="filters[one.name]"
        :options="[...one.options]"
        :icon="one.icon"
        :placeholder="$t(`filters.${one.name}`)"
      />
      <UiButton
        v-for="flag in flags"
        :key="flag.name"
        size="lg"
        :icon="flag.icon"
        :tone="filters[flag.name] ? 'mint' : 'line'"
        :aria-pressed="!!filters[flag.name]"
        @click="filters[flag.name] = filters[flag.name] ? '' : '1'"
      >
        {{ flag.label }}
      </UiButton>
    </div>
  </div>
</template>
