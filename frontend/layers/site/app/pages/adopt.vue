<script setup lang="ts">
const { t } = useI18n()
const { filters, query, active, clear } = useFilters(['q', 'species_id', 'breed_id', 'gender', 'age', 'photos', 'governorate_id', 'city_id', 'lat', 'lng', 'km'])
usePageSeo(() => ({ title: t('adopt.title'), description: t('adopt.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('adopt.title')"
    :sub="$t('adopt.sub')"
    icon="house-heart"
  />
  <UiFilters
    :filters="filters"
    :active="active"
    @clear="clear"
  />
  <PetPublicList
    :query="query()"
    :title="$t('adopt.none')"
    :body="$t('adopt.none_body')"
  />
</template>
