<script setup lang="ts">
/** The door to one part of the control center. */
defineProps<{ to: string, icon: string, title: string, sub: string, changed?: number, alert?: boolean }>()
</script>

<template>
  <UiLink
    :to="to"
    class="flex items-center gap-4 rounded-tile bg-card p-4 line-inset hover:shadow-[inset_0_0_0_2px_var(--color-brand)]"
  >
    <UiWell
      :icon="icon"
      :size="64"
      :tone="alert ? 'red' : 'brand'"
    />
    <span class="min-w-0 flex-1">
      <b class="block text-lg leading-snug">{{ title }}</b>
      <span class="text-[0.9375rem] text-mute">{{ sub }}</span>
    </span>
    <UiTag
      v-if="changed"
      tone="mint"
    >
      {{ $t('control.changed', { n: changed }) }}
    </UiTag>
  </UiLink>
</template>
