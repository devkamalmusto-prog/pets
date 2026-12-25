<script setup lang="ts">
defineProps<{ steps: { label: string, icon: string }[], at: number }>()
</script>

<template>
  <ol
    class="grid gap-2"
    :style="{ gridTemplateColumns: `repeat(${steps.length}, minmax(0, 1fr))` }"
  >
    <li
      v-for="(step, index) in steps"
      :key="step.label"
      :aria-current="index === at ? 'step' : undefined"
      class="flex items-center gap-2 border-t-[5px] pt-3 text-sm font-bold md:gap-2.5 md:text-[0.9375rem]"
      :class="index < at ? 'border-mint text-mint-ink' : index === at ? 'border-brand text-brand' : 'border-well text-mute'"
    >
      <UiIcon
        :name="index < at ? 'check' : step.icon"
        :size="24"
      />
      <span class="truncate">{{ step.label }}</span>
    </li>
  </ol>
</template>
