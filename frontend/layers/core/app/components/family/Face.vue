<script setup lang="ts">
import type { FamilyNode } from '#layers/core/shared/types/family'

/** One face of the tree, sized by the room the tree has. An empty place is a dashed ring. */
defineProps<{ node?: FamilyNode | null, role?: string, icon: string, active?: boolean, small?: boolean, tight?: boolean, waiting?: boolean, open?: boolean }>()
defineEmits<{ choose: [] }>()
const RINGS = { male: 'ring-[#7fc4ff]', female: 'ring-[#ff9dc2]', none: 'ring-white/70' }
</script>

<template>
  <button
    type="button"
    class="group flex w-full min-w-0 flex-col items-center gap-1.5 rounded-2xl p-1 text-center"
    :aria-pressed="active"
    :disabled="!node && !open"
    @click="$emit('choose')"
  >
    <span
      class="relative grid place-items-center rounded-full ring-3 ring-offset-3 ring-offset-brand transition-transform group-enabled:group-hover:scale-105"
      :class="[
        small ? 'size-13 @2xl:size-16' : 'size-18 @2xl:size-24',
        node ? RINGS[node.gender ?? 'none'] : 'border-2 border-dashed border-white/45 ring-transparent',
        active && 'scale-105 outline-4 outline-offset-6 outline-mint',
      ]"
    >
      <UiAvatar
        v-if="node"
        :media="node.photo"
        :name="node.name"
        :icon="icon"
        :size="96"
        class="size-full!"
      />
      <UiIcon
        v-else
        :name="waiting ? 'clock' : open ? 'plus' : 'circle-help'"
        :size="small ? 24 : 34"
        class="text-white/75"
      />
      <span
        v-if="node && !node.written"
        class="absolute -bottom-1 -end-1 grid size-6.5 place-items-center rounded-full bg-mint text-[#17042b] @2xl:size-8"
      ><UiIcon
        name="qr-code"
        :size="17"
      /></span>
    </span>
    <span class="w-full min-w-0 leading-tight">
      <b class="block truncate text-[14px] @2xl:text-base">{{ node?.name ?? role }}</b>
      <small
        v-if="node"
        class="block truncate text-xs text-white/75 @2xl:text-sm"
      >{{ role ?? node.birth_year }}<span
        v-if="role && node.birth_year"
        :class="{ '@max-2xl:hidden': small, '@max-4xl:hidden': tight }"
      > · {{ node.birth_year }}</span></small>
    </span>
  </button>
</template>
