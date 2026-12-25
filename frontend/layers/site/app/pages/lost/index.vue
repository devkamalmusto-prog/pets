<script setup lang="ts">
const { t } = useI18n()
const { area, ago, distance } = useFormat()
const { filters, query, active, clear } = useFilters(['species_id', 'governorate_id', 'city_id', 'lat', 'lng', 'km'])
const list = useList(() => openApi.lost, { query })
const pins = computed(() => list.items.value.filter(row => row.address.location).map(row => ({ id: row.id, label: row.pet.name, tone: 'red' as const, to: `/lost/${row.id}`, ...row.address.location! })))
usePageSeo(() => ({ title: t('lost.title'), description: t('lost.description') }))
</script>

<template>
  <UiPageHead
    :title="$t('lost.title')"
    :sub="$t('lost.sub')"
    icon="siren"
  >
    <UiButton
      to="/app/pets"
      tone="red"
      icon="siren"
    >
      {{ $t('lost.report') }}
    </UiButton>
  </UiPageHead>
  <UiFilters
    :filters="filters"
    :active="active"
    @clear="clear"
  />
  <DirectoryBrowser
    v-slot="{ row }"
    :list="list"
    :pins="pins"
    :title="$t('lost.none')"
  >
    <PetTile
      :pet="row.pet"
      :to="`/lost/${row.id}`"
    >
      <div class="flex w-full flex-col gap-2">
        <p class="flex items-center gap-1.5 text-[0.90625rem] text-mute">
          <UiIcon
            name="map-pin"
            :size="20"
          />
          <span class="truncate">{{ [area(row.address), row.distance_km === null ? '' : distance(row.distance_km)].filter(Boolean).join(' · ') }}</span>
        </p>
        <UiButton
          :to="`/lost/${row.id}`"
          tone="red"
          size="sm"
          icon="eye"
        >
          {{ $t('lost.seen_ago', { ago: ago(row.last_seen_at) }) }}
        </UiButton>
      </div>
    </PetTile>
  </DirectoryBrowser>
</template>
