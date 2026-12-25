<script setup lang="ts">
import type { Desk } from '#layers/core/shared/types/clinic'

/** Every page of a desk: it knows the practice and what the reader may do there. "task" is a page with one thing to do. */
const props = defineProps<{ title: string, icon: string, sub?: string, back?: string, task?: boolean, wide?: boolean }>()
defineSlots<{ default: (scope: { desk: Desk, refresh: () => Promise<unknown> }) => unknown, actions: (scope: { desk: Desk }) => unknown }>()
const route = useRoute()
const { id, data: desk, loading, error, refresh } = useDesk()
const localePath = useLocalePath()
watch(desk, (now) => {
  // The desk opens on the day's list. Someone who only answers messages starts there instead.
  if (now && route.path === localePath(`/desk/${id}`) && !now.abilities.includes('desk')) {
    const first = DESK_LINKS.find(([, , , ability]) => now.abilities.includes(ability))
    if (first) void navigateTo(localePath(`/desk/${id}${first[0]}`), { replace: true })
  }
}, { immediate: true })
usePageSeo(() => ({ title: props.title, hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="desk">
      <UiSheet
        v-if="task"
        :title="title"
        :sub="sub ?? desk.name"
        :icon="icon"
        :wide="wide"
        :back="back"
      >
        <template #actions>
          <slot
            name="actions"
            :desk="desk"
          />
        </template>
        <slot
          :desk="desk"
          :refresh="refresh"
        />
      </UiSheet>
      <template v-else>
        <UiPageHead
          :title="title"
          :sub="sub ?? desk.name"
          :icon="icon"
          :back="back"
        >
          <slot
            name="actions"
            :desk="desk"
          />
        </UiPageHead>
        <slot
          :desk="desk"
          :refresh="refresh"
        />
      </template>
    </template>
  </UiAsync>
</template>
