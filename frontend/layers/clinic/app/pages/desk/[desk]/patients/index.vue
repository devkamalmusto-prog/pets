<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { filters, query, clear } = useFilters(['q'])
const list = useList(() => deskApi.patients(id), { client: true, query: () => ({ ...query(), per_page: 18 }) })
</script>

<template>
  <ClinicFrame
    :title="$t('desk.patients')"
    icon="paw-print"
  >
    <UiFilters
      :filters="filters"
      :active="0"
      :placeholder="$t('desk.search_patient')"
      @clear="clear"
    />
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      :title="$t('desk.no_patients')"
      :body="$t('desk.no_patients_body')"
      tall
      @retry="list.refresh"
    >
      <UiGrid>
        <PetTile
          v-for="pet in list.items.value"
          :key="pet.id"
          :pet="pet"
          :to="`/desk/${id}/patients/${pet.id}`"
        >
          <UiButton
            :to="`/desk/${id}/patients/${pet.id}`"
            tone="soft"
            size="sm"
            icon="folder-open"
          >
            {{ $t('common.open') }}
          </UiButton>
        </PetTile>
      </UiGrid>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </ClinicFrame>
</template>
