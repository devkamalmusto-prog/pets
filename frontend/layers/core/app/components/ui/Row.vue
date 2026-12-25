<script setup lang="ts">
import { UiLink } from '#components'

/** One line of any list: what it is, when, its state and what can be done. It folds when its list is narrow. */
defineProps<{ icon?: string, title: string, sub?: string | null, when?: string | null, to?: string, tone?: 'brand' | 'mint' | 'red' | 'amber' }>()
</script>

<template>
  <li class="flex flex-wrap items-center gap-3 py-3 @2xl:flex-nowrap @2xl:gap-4">
    <slot name="lead">
      <UiWell
        v-if="icon"
        :icon="icon"
        :tone="tone"
      />
    </slot>
    <div class="flex min-w-0 flex-1 basis-32 flex-wrap items-center gap-x-4 gap-y-1 @2xl:flex-nowrap">
      <div class="min-w-0 basis-full @2xl:flex-[1.6] @2xl:basis-0">
        <component
          :is="to ? UiLink : 'b'"
          :to="to"
          class="block truncate text-[1.0625rem] font-bold leading-snug"
          :class="{ 'hover:text-brand-2 hover:underline': to }"
        >
          {{ title }}
        </component>
        <p
          v-if="sub"
          class="truncate text-[0.90625rem] text-mute"
        >
          {{ sub }}
        </p>
      </div>
      <span
        v-if="when"
        class="text-[0.90625rem] text-mute tabular-nums @2xl:flex-1 @2xl:text-base"
      >{{ when }}</span>
      <div
        v-if="$slots.state"
        class="flex flex-wrap gap-1.5 @2xl:flex-1"
      >
        <slot name="state" />
      </div>
    </div>
    <div
      v-if="$slots.default"
      class="ms-auto flex shrink-0 items-center gap-1.5"
    >
      <slot />
    </div>
  </li>
</template>
