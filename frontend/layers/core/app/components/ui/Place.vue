<script setup lang="ts">
import type { Option } from '#layers/core/shared/types/api'

/** Address of anything on the platform, always asked the same way: governorate, city, district, street, spot. */
withDefaults(defineProps<{ pin?: boolean, street?: boolean, pinLabel?: string }>(), { street: true })
const form = inject(FORM)!

const text = (name: string) => form.values[name] as string | null
const { options: governorates } = useOptions(() => 'governorates')
const { options: cities } = useOptions(() => text('governorate_id') ? 'cities' : null, () => text('governorate_id'))
const middle = computed(() => {
  const place = (rows: Option[], name: string) => rows.find(row => row.value === text(name))?.location
  return place(cities.value, 'city_id') ?? place(governorates.value, 'governorate_id') ?? null
})

/** A city belongs to one governorate, so a new governorate empties it. */
watch(() => form.values.governorate_id, () => form.values.city_id && form.change('city_id', null))
</script>

<template>
  <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
    <UiSelect
      name="governorate_id"
      list="governorates"
      icon="map"
      :label="$t('place.governorate')"
    />
    <UiSelect
      name="city_id"
      list="cities"
      icon="building-2"
      :parent="text('governorate_id')"
      needs-parent
      :label="$t('place.city')"
      :placeholder="text('governorate_id') ? undefined : $t('place.governorate_first')"
    />
    <UiText
      name="district"
      icon="map-pinned"
      :label="$t('place.district')"
      :length="80"
    />
    <UiText
      v-if="street"
      name="address"
      icon="navigation"
      :label="$t('place.street')"
      :length="200"
    />
    <UiPin
      v-if="pin"
      name="location"
      class="md:col-span-2"
      :center="middle"
      :label="pinLabel"
    />
  </div>
</template>
