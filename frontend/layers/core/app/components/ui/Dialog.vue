<script setup lang="ts">
/** Every window of the platform. The browser's own dialog gives focus handling and the Escape key. */
const { wide = false, locked = false } = defineProps<{ title: string, wide?: boolean, locked?: boolean, plain?: boolean }>()
const open = defineModel<boolean>({ required: true })
const box = useTemplateRef('box')

watch([open, box], () => {
  if (open.value) box.value?.showModal()
  else box.value?.close()
}, { flush: 'post' })

function close() {
  if (!locked) open.value = false
}
</script>

<template>
  <Teleport to="body">
    <dialog
      v-if="open"
      ref="box"
      :aria-label="title"
      class="fixed inset-x-0 bottom-0 top-auto m-0 max-h-[92dvh] w-full max-w-none animate-up overflow-auto rounded-t-[26px] bg-card p-0 text-ink shadow-pop backdrop:bg-[rgb(32_6_56/0.55)] md:inset-0 md:m-auto md:h-fit md:rounded-panel"
      :class="wide ? 'md:max-w-[720px]' : 'md:max-w-[460px]'"
      @cancel.prevent="close"
      @mousedown.self="close"
    >
      <div class="flex flex-col gap-4 p-4 pb-[max(20px,env(safe-area-inset-bottom))] md:gap-5 md:p-7">
        <header
          v-if="!plain"
          class="flex items-center justify-between gap-3"
        >
          <h2 class="text-2xl">
            {{ title }}
          </h2>
          <UiButton
            tone="ghost"
            icon="x"
            :label="$t('common.close')"
            @click="close"
          />
        </header>
        <slot />
      </div>
    </dialog>
  </Teleport>
</template>
