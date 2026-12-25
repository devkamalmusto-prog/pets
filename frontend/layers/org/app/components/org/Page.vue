<script setup lang="ts">
import type { ManagedOrganization } from '#layers/core/shared/types/directory'

/** One task about one organization, on a page of its own. */
const props = defineProps<{ title: string, icon: string, tab: string, wide?: boolean }>()
defineSlots<{ default: (scope: { organization: ManagedOrganization }) => unknown }>()
const id = String(useRoute().params.id)
const { data: row, loading, error, refresh } = useQuery(() => orgApi.one(id), { client: true, vital: true })
usePageSeo(() => ({ title: props.title, hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      :title="title"
      :sub="row.name"
      :icon="icon"
      :wide="wide"
      :back="`/org/${id}?tab=${tab}`"
    >
      <slot :organization="row" />
    </UiSheet>
  </UiAsync>
</template>
