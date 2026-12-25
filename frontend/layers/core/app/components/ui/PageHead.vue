<script setup lang="ts">
/** The top of every page. With "back" it also shows the way to the page above. */
defineProps<{ title: string, sub?: string, icon?: string, back?: string }>()
</script>

<template>
  <header class="flex flex-wrap items-center gap-3">
    <UiButton
      v-if="back"
      :to="back"
      tone="soft"
      icon="arrow-left"
      class="rtl:[&_svg]:-scale-x-100"
      :label="$t('common.back')"
    />
    <UiWell
      v-if="icon"
      :icon="icon"
      :size="60"
    />
    <div class="min-w-40 flex-1">
      <h1 class="text-2xl md:text-[1.875rem]">
        {{ title }}
      </h1>
      <p
        v-if="sub"
        class="text-mute"
      >
        {{ sub }}
      </p>
    </div>
    <slot />
  </header>
</template>
