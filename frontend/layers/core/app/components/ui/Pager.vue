<script setup lang="ts">
defineProps<{ pager: { hasNext: boolean, hasPrevious: boolean, next: () => void, previous: () => void } }>()
</script>

<template>
  <nav
    v-if="pager.hasNext || pager.hasPrevious"
    class="flex justify-center gap-3"
    :aria-label="$t('common.pages')"
  >
    <UiButton
      tone="soft"
      size="sm"
      :disabled="!pager.hasPrevious"
      @click="pager.previous()"
    >
      <UiIcon
        name="chevron-left"
        class="rtl:-scale-x-100"
      />
      {{ $t('common.previous') }}
    </UiButton>
    <UiButton
      tone="soft"
      size="sm"
      :disabled="!pager.hasNext"
      @click="pager.next()"
    >
      {{ $t('common.next') }}
      <UiIcon
        name="chevron-right"
        class="rtl:-scale-x-100"
      />
    </UiButton>
  </nav>
</template>
