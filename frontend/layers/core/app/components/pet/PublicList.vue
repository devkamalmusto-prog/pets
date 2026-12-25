<script setup lang="ts">
import type { Query } from '#layers/core/shared/types/api'

/** Public pets: for adoption, of a person, of an organization. */
const props = defineProps<{ query?: Query, title?: string, body?: string }>()
const list = useList(() => openApi.pets, { query: () => ({ per_page: 12, ...props.query }) })
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    :title="title ?? $t('pet.none')"
    :body="body"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <PetTile
        v-for="pet in list.items.value"
        :key="pet.id"
        :pet="pet"
        :to="`/pets/${pet.slug}`"
      >
        <UiButton
          :to="`/pets/${pet.slug}`"
          tone="soft"
          size="sm"
          icon="id-card"
          class="flex-1"
        >
          {{ $t('pet.open_card') }}
        </UiButton>
      </PetTile>
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
