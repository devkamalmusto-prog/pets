<script setup lang="ts">
/** Labelled facts. Empty ones are left out instead of showing dashes. */
const props = defineProps<{ facts: { label: string, value: string | number | null | undefined, icon?: string, ltr?: boolean }[] }>()
const known = computed(() => props.facts.filter(fact => fact.value !== null && fact.value !== undefined && fact.value !== ''))
</script>

<template>
  <dl class="grid grid-flow-dense grid-cols-2 gap-2.5 md:grid-cols-[repeat(auto-fill,minmax(12.5rem,1fr))] md:gap-3">
    <div
      v-for="fact in known"
      :key="fact.label"
      class="flex items-center gap-3 rounded-2xl bg-page p-3"
      :class="{ 'max-md:col-span-2': fact.ltr }"
    >
      <UiIcon
        v-if="fact.icon"
        :name="fact.icon"
        :size="28"
        class="text-brand"
      />
      <div class="min-w-0">
        <dt class="text-sm text-mute">
          {{ fact.label }}
        </dt>
        <dd class="break-words font-bold leading-snug tabular-nums">
          <bdi :dir="fact.ltr ? 'ltr' : undefined">{{ fact.value }}</bdi>
        </dd>
      </div>
    </div>
  </dl>
</template>
