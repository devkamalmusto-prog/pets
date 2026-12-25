<script setup lang="ts">
/** Animals in the organization's care, each with its own file. */
const props = defineProps<{ organizationId: string }>()
const list = useList(() => ownerApi.pets, { client: true, query: () => ({ organization_id: props.organizationId, per_page: 12 }) })
</script>

<template>
  <div class="flex justify-end">
    <UiButton
      :to="`/app/pets/new?organization=${organizationId}`"
      icon="plus"
    >
      {{ $t('org.pet_add') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="paw-print"
    :title="$t('org.no_pets')"
    :body="$t('org.no_pets_body')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <PetTile
        v-for="pet in list.items.value"
        :key="pet.id"
        :pet="pet"
        :to="`/app/pets/${pet.id}`"
      />
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
