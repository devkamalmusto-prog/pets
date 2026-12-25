<script setup lang="ts">
import type { FamilyNode } from '#layers/core/shared/types/family'

/** The relative someone tapped: who they are and what can be opened from here. */
defineProps<{ node: FamilyNode | null, role?: string, icon: string, climbable?: boolean }>()
defineEmits<{ climb: [] }>()
</script>

<template>
  <div class="flex flex-wrap items-center gap-3 rounded-tile bg-white p-3.5 text-ink">
    <UiAvatar
      v-if="node"
      :media="node.photo"
      :name="node.name"
      :icon="icon"
      :size="64"
    />
    <div class="min-w-36 flex-1">
      <b class="block text-lg leading-tight">{{ node?.name ?? role }}</b>
      <p class="text-[0.9375rem] text-mute">
        {{ node ? [role, node.breed, node.birth_year].filter(Boolean).join(' · ') : $t('family.empty_place') }}
      </p>
      <p
        v-if="node?.note"
        class="text-[0.9375rem]"
      >
        {{ node.note }}
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <UiButton
        v-if="climbable"
        tone="soft"
        size="sm"
        icon="network"
        @click="$emit('climb')"
      >
        {{ $t('family.climb') }}
      </UiButton>
      <UiButton
        v-if="node?.slug"
        :to="`/pets/${node.slug}`"
        size="sm"
        icon="id-card"
      >
        {{ $t('pet.open_card') }}
      </UiButton>
      <slot />
    </div>
  </div>
</template>
