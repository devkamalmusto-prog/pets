<script setup lang="ts">
import { UiLink } from '#components'

/** A row of headline numbers. A total with a link opens the list behind it. */
defineProps<{ totals: { icon: string, label: string, value: string | number, to?: string, alert?: boolean }[] }>()
</script>

<template>
  <ul class="grid grid-cols-2 gap-2.5 md:auto-cols-fr md:grid-flow-col md:grid-cols-none md:gap-4">
    <li
      v-for="total in totals"
      :key="total.label"
    >
      <component
        :is="total.to ? UiLink : 'div'"
        :to="total.to"
        class="flex h-full items-center gap-3 rounded-tile bg-card p-3.5 line-inset md:gap-4 md:p-5"
        :class="{ 'hover:bg-well': total.to }"
      >
        <UiWell
          :icon="total.icon"
          :size="52"
          :tone="total.alert ? 'amber' : 'brand'"
        />
        <span class="min-w-0">
          <b class="block text-[clamp(1.0625rem,5.2vw,1.5rem)] leading-tight tabular-nums md:text-[clamp(1.25rem,2.3vw,1.875rem)]">{{ total.value }}</b>
          <small class="block text-sm leading-snug text-mute">{{ total.label }}</small>
        </span>
      </component>
    </li>
  </ul>
</template>
