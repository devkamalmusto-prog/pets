<script setup lang="ts">
const steps = [['account', 'user-plus'], ['pet', 'paw-print'], ['tag', 'qr-code'], ['care', 'calendar-check']] as const
</script>

<template>
  <section class="flex flex-col gap-5">
    <h2 class="text-3xl md:text-4xl">
      {{ $t('home.steps.title') }}
    </h2>
    <ol class="grid grid-cols-2 gap-2.5 md:grid-cols-4 md:gap-4">
      <li
        v-for="([key, icon]) in steps"
        :key="key"
        class="flex flex-col gap-3 rounded-tile bg-card p-4 line-inset md:rounded-panel md:p-6"
      >
        <UiWell
          :icon="icon"
          :size="72"
        />
        <b class="text-lg leading-snug md:text-xl">{{ $t(`home.steps.${key}`) }}</b>
        <span class="text-[0.9375rem] text-mute">{{ $t(`home.steps.${key}_body`) }}</span>
      </li>
    </ol>
  </section>
</template>
