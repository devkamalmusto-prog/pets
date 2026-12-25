<script setup lang="ts" generic="T extends { id: string }">
import type { MapPin } from '#layers/core/app/components/ui/Map.client.vue'
import type { useList } from '#layers/core/app/composables/useList'

/** Results as cards or on a map. Organizations and vets share it. */
const props = defineProps<{ list: ReturnType<typeof useList<T>>, pins: MapPin[], title: string }>()
const view = useTab(() => ['cards', 'map'] as const, 'view')
</script>

<template>
  <div class="flex items-center justify-end gap-2">
    <UiButton
      v-for="([key, icon]) in ([['cards', 'layout-dashboard'], ['map', 'map']] as const)"
      :key="key"
      size="sm"
      :icon="icon"
      :tone="view === key ? 'brand' : 'line'"
      :aria-pressed="view === key"
      @click="view = key"
    >
      {{ $t(key === 'map' ? 'common.map' : 'common.list') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="props.list.loading.value"
    :error="props.list.error.value"
    :empty="props.list.empty.value"
    icon="hospital"
    :title="title"
    :body="$t('directory.none_body')"
    tall
    :rows="8"
    @retry="props.list.refresh"
  >
    <UiMap
      v-if="view === 'map'"
      :pins="pins"
      class="h-[60dvh]"
    />
    <UiGrid v-else>
      <slot
        v-for="row in props.list.items.value"
        :key="row.id"
        :row="row"
      />
    </UiGrid>
    <UiPager :pager="props.list.pager" />
  </UiAsync>
</template>
