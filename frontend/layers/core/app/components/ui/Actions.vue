<script setup lang="ts">
/** The end of every form: the way back and the one button that goes on. */
withDefaults(defineProps<{
  label: string
  icon?: string
  tone?: 'brand' | 'mint' | 'red'
  ready: boolean
  busy?: boolean
  /** Shows a button to the step before. */
  back?: boolean
}>(), { tone: 'brand' })
defineEmits<{ back: [] }>()
</script>

<template>
  <div class="flex gap-2 md:justify-end">
    <UiButton
      v-if="back"
      tone="line"
      size="lg"
      @click="$emit('back')"
    >
      {{ $t('common.back') }}
    </UiButton>
    <UiButton
      type="submit"
      size="lg"
      class="flex-1 md:min-w-60 md:flex-none"
      :tone="tone"
      :icon="icon"
      :disabled="!ready"
      :busy="busy"
    >
      {{ label }}
    </UiButton>
  </div>
</template>
