<script setup lang="ts">
type Name = 'q' | 'governorate_id' | 'city_id' | 'species_id' | 'breed_id' | 'service_id' | 'specialty_id' | 'gender' | 'emergency' | 'verified' | 'lat' | 'lng' | 'km'

/** One filter bar for every list. A row on wide screens, a window behind one button on phones. */
const props = defineProps<{ filters: Partial<Record<Name, string>>, active: number, placeholder?: string }>()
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
  Object.assign(filters, at ? { lat: String(at.lat), lng: String(at.lng), km: '30' } : { lat: '', lng: '', km: '' })
}

const genders = computed(() => (['male', 'female'] as const).map(value => ({ value, label: t(`pet.${value}`), icon: GENDER_ICONS[value] })))
const flags = computed(() => ([['emergency', 'ambulance'], ['verified', 'badge-check']] as const).filter(([name]) => has(name)).map(([name, icon]) => ({ name, icon, label: t(`filters.${name}`) })))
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
        @click="open = true"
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
    <component
      :is="open ? resolveComponent('UiDialog') : 'div'"
      v-model="open"
      :title="$t('common.filters')"
      :class="open ? '' : 'max-md:hidden md:flex-1'"
    >
      <div
        class="grid gap-2.5"
        :class="{ 'md:grid-cols-[repeat(auto-fit,minmax(200px,1fr))]': !open }"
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
          v-if="has('gender')"
          v-model="filters.gender"
          :options="genders"
          icon="venus"
          :placeholder="$t('pet.gender')"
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
      <UiButton
        v-if="open"
        icon="check"
        @click="open = false"
      >
        {{ $t('filters.show') }}
      </UiButton>
    </component>
  </div>
</template>
