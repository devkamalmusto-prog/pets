<script setup lang="ts">
const { t } = useI18n()
const { filters, query, active, clear } = useFilters(['q', 'governorate_id', 'city_id', 'specialty_id', 'rating', 'sort', 'open_now', 'bookable', 'lat', 'lng', 'km'])
const list = useList(() => openApi.vets, { query })
const pins = computed(() => list.items.value.filter(row => row.address.location)
  .map(row => ({ id: row.id, label: t('directory.doctor', { name: row.person.name }), to: `/vets/${row.slug}`, ...row.address.location! })))

usePageSeo(() => ({ title: t('directory.vets_title'), description: t('directory.vets_description') }))
</script>

<template>
  <UiPageHead
    :title="$t('directory.vets_title')"
    icon="stethoscope"
  >
    <UiButton
      to="/directory"
      tone="soft"
      icon="hospital"
    >
      {{ $t('directory.places') }}
    </UiButton>
  </UiPageHead>
  <UiFilters
    :filters="filters"
    :active="active"
    :sorts="['rating', 'newest', 'nearest']"
    :placeholder="$t('directory.search_vets')"
    @clear="clear"
  />
  <DirectoryBrowser
    v-slot="{ row }"
    :list="list"
    :pins="pins"
    :title="$t('directory.none')"
  >
    <PlaceVetTile :row="row" />
  </DirectoryBrowser>
</template>
