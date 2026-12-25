<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

/** One task about one pet, on a page of its own. */
const props = defineProps<{ title: string, icon: string, sub?: string, tab?: string, back?: string, wide?: boolean, bare?: boolean }>()
defineSlots<{ default: (scope: { pet: Pet, refresh: () => Promise<unknown> }) => unknown, actions: (scope: { pet: Pet }) => unknown }>()
const id = String(useRoute().params.id)
const { data: pet, loading, error, refresh } = useQuery(() => ownerApi.pet(id), { client: true, vital: true })
usePageSeo(() => ({ title: props.title, hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="pet"
      :title="title"
      :sub="sub ?? pet.name"
      :icon="icon"
      :wide="wide"
      :bare="bare"
      :back="back ?? `/app/pets/${id}${tab ? `?tab=${tab}` : ''}`"
    >
      <template #actions>
        <slot
          name="actions"
          :pet="pet"
        >
          <UiAvatar
            :media="pet.photo"
            :name="pet.name"
            :icon="pet.species.icon"
            :size="60"
          />
        </slot>
      </template>
      <slot
        :pet="pet"
        :refresh="refresh"
      />
    </UiSheet>
  </UiAsync>
</template>
