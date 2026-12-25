<script setup lang="ts" generic="T extends string">
export interface Tab<K extends string> { key: K, label: string, icon: string, count?: number }

const props = defineProps<{ tabs: Tab<T>[], label: string }>()
const open = defineModel<T>({ required: true })
const buttons = useTemplateRef<HTMLButtonElement[]>('buttons')

/** Arrow keys walk through the tabs, as readers expect. */
function step(event: KeyboardEvent, move: number) {
  const forward = document.documentElement.dir === 'rtl' ? -move : move
  const at = props.tabs.findIndex(tab => tab.key === open.value)
  const next = (at + forward + props.tabs.length) % props.tabs.length
  open.value = props.tabs[next]!.key
  buttons.value?.[next]?.focus()
  event.preventDefault()
}
</script>

<template>
  <div
    role="tablist"
    :aria-label="label"
    class="no-bar -mx-1 flex gap-1.5 overflow-x-auto p-1"
    @keydown.right="step($event, 1)"
    @keydown.left="step($event, -1)"
  >
    <button
      v-for="tab in tabs"
      :key="tab.key"
      ref="buttons"
      type="button"
      role="tab"
      :aria-selected="tab.key === open"
      :tabindex="tab.key === open ? 0 : -1"
      class="flex h-13 shrink-0 items-center gap-2.5 whitespace-nowrap rounded-2xl px-4 font-bold text-mute hover:bg-well/60 hover:text-brand aria-selected:bg-well aria-selected:text-brand"
      @click="open = tab.key; ($event.currentTarget as HTMLElement).scrollIntoView({ inline: 'center', block: 'nearest' })"
    >
      <UiIcon
        :name="tab.icon"
        :size="26"
      />
      {{ tab.label }}
      <span
        v-if="tab.count"
        class="grid h-6 min-w-6 place-items-center rounded-full bg-brand px-1.5 text-[0.8125rem] text-white tabular-nums"
      >{{ tab.count }}</span>
    </button>
  </div>
</template>
