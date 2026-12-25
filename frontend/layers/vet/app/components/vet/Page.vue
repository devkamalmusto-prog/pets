<script setup lang="ts">
import type { VetPetFile } from '#layers/core/shared/types/pets'

/** One task on the open file of a pet. A closed file sends the vet back to open it again. */
const props = defineProps<{ title: string, icon: string, sub?: string, tab?: string, wide?: boolean }>()
defineSlots<{ default: (scope: { pet: VetPetFile }) => unknown, actions: () => unknown }>()
const id = String(useRoute().params.id)
const { data: pet, loading, error, refresh } = useQuery(() => vetApi.pet(id), { client: true })
usePageSeo(() => ({ title: props.title, hidden: true }))
</script>

<template>
  <VetClosed v-if="error && [403, 404].includes(error.status)" />
  <UiAsync
    v-else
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
      :back="`/vet/pets/${id}${tab ? `?tab=${tab}` : ''}`"
    >
      <template #actions>
        <slot name="actions" />
        <UiAvatar
          :media="pet.photo"
          :name="pet.name"
          :icon="pet.species.icon"
          :size="60"
        />
      </template>
      <slot :pet="pet" />
    </UiSheet>
  </UiAsync>
</template>
