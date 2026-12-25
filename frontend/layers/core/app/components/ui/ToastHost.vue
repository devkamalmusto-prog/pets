<script setup lang="ts">
const toast = useOpenToast()

async function undo() {
  const action = toast.value?.undo
  toast.value = null
  await action?.()
}
</script>

<template>
  <div
    aria-live="polite"
    class="no-print pointer-events-none fixed inset-x-4 top-[72px] z-50 flex justify-center md:bottom-7 md:top-auto"
  >
    <div
      v-if="toast"
      class="pointer-events-auto flex min-h-15 max-w-xl animate-up items-center gap-3.5 rounded-[18px] px-5 py-2 font-bold text-white shadow-pop"
      :class="toast.bad ? 'bg-red' : 'bg-ink'"
    >
      <UiIcon
        :name="toast.bad ? 'circle-alert' : 'circle-check'"
        :size="26"
      />
      <span class="min-w-0">{{ toast.text }}</span>
      <UiLink
        v-if="toast.link"
        :to="toast.link.to"
        class="shrink-0 rounded-xl bg-white px-3.5 py-2 text-ink"
        @click="toast = null"
      >
        {{ toast.link.label }}
      </UiLink>
      <button
        v-if="toast.undo"
        type="button"
        class="flex min-h-11 shrink-0 items-center gap-2 px-2 font-extrabold text-[#8fe5c9]"
        @click="undo"
      >
        <UiIcon
          name="undo-2"
          :size="22"
        />
        {{ $t('common.undo') }}
      </button>
    </div>
  </div>
</template>
