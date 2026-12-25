<script setup lang="ts">
/** Search box and one drop-down above any admin list. */
defineProps<{ choices?: { value: string, label: string, icon?: string }[], label?: string, bin?: boolean }>()
const term = defineModel<string>('term', { default: '' })
const status = defineModel<string | null>('status', { default: null })
const trashed = defineModel<boolean>('trashed', { default: false })

const typed = ref(term.value)
let timer: ReturnType<typeof setTimeout>
watch(typed, (now) => {
  clearTimeout(timer)
  timer = setTimeout(() => term.value = String(now ?? ''), 350)
})
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <UiText
      v-model="typed"
      type="search"
      icon="search"
      class="min-w-52 flex-1"
      :placeholder="$t('common.search')"
    />
    <UiSelect
      v-if="choices"
      v-model="status"
      icon="funnel"
      class="min-w-44 flex-1 md:max-w-64"
      :options="choices"
      :placeholder="label"
    />
    <UiButton
      v-if="bin"
      :tone="trashed ? 'brand' : 'line'"
      icon="trash-2"
      :aria-pressed="trashed"
      @click="trashed = !trashed"
    >
      {{ $t('common.deleted') }}
    </UiButton>
    <slot />
  </div>
</template>
