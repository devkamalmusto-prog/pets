<script setup lang="ts">
import type { Option } from '#layers/core/shared/types/api'
import type { FieldProps } from '../../composables/useField'

/**
 * The one drop-down of the platform: search inside, keyboard, icons, and a sheet from below on phones.
 * Give it `options`, or the name of a managed `list` and, for a list under another, its `parent`.
 */
const props = defineProps<FieldProps & {
  options?: Option[]
  list?: string
  parent?: string | null
  /** The list opens only after its parent is chosen. */
  needsParent?: boolean
  placeholder?: string
  multiple?: boolean
}>()
const emit = defineEmits<{ 'update:modelValue': [value: string | string[] | null] }>()
const { id, value, state, message, required, inForm, leave } = useField<string | string[] | null>(props, emit)
const { join } = useFormat()

const closed = computed(() => props.disabled || (props.needsParent && !props.parent))
const remote = useOptions(() => props.list && !closed.value ? props.list : null, () => props.parent)
const all = computed(() => props.options ?? (closed.value ? [] : remote.options.value))
const chosen = computed(() => ([] as string[]).concat(value.value ?? []))
const text = computed(() => join(all.value.filter(option => chosen.value.includes(option.value)).map(option => option.label)))

const isOpen = ref(false)
const term = ref('')
const at = ref(0)
const panel = useTemplateRef('panel')
const trigger = useTemplateRef('trigger')
const search = useTemplateRef('search')
const rows = useTemplateRef<HTMLElement[]>('rows')

/** Arabic is written many ways; searching should not care which. */
const plain = (word: string) => word.toLowerCase().normalize('NFKD').replace(/\p{M}|\u0640/gu, '').replace(/\u0671/g, '\u0627').replace(/\u0649/g, '\u064A').replace(/\u0629/g, '\u0647')
const shown = computed(() => {
  const wanted = plain(term.value.trim())
  return wanted ? all.value.filter(option => plain(option.label).includes(wanted)) : all.value
})
watch(shown, () => at.value = 0)

async function open() {
  if (closed.value || isOpen.value) return
  term.value = ''
  isOpen.value = true
  await nextTick()
  place()
  panel.value?.showPopover()
  at.value = Math.max(0, shown.value.findIndex(option => chosen.value.includes(option.value)))
  search.value?.focus({ preventScroll: true })
  rows.value?.[at.value]?.scrollIntoView({ block: 'nearest' })
}

/** Beside the field on wide screens. On phones the style sheet turns it into a sheet. */
function place() {
  const box = trigger.value!.getBoundingClientRect()
  const height = Math.min(380, 76 + all.value.length * 52)
  const above = box.bottom + height > innerHeight && box.top > height
  const width = Math.max(box.width, 260)
  const spot = {
    '--left': `${Math.min(box.left, innerWidth - width - 8)}px`,
    '--width': `${width}px`,
    '--top': above ? 'auto' : `${box.bottom + 6}px`,
    '--bottom': above ? `${innerHeight - box.top + 6}px` : 'auto',
  }
  Object.entries(spot).forEach(([name, value]) => panel.value!.style.setProperty(name, value))
}

function shut(back = true) {
  if (!isOpen.value) return
  isOpen.value = false
  if (back) trigger.value?.focus({ preventScroll: true })
  leave()
}

function pick(option: Option | undefined) {
  if (!option) return
  if (props.multiple) {
    value.value = chosen.value.includes(option.value) ? chosen.value.filter(one => one !== option.value) : [...chosen.value, option.value]
    return
  }
  value.value = option.value
  shut()
}

function move(step: number) {
  at.value = Math.min(shown.value.length - 1, Math.max(0, at.value + step))
  rows.value?.[at.value]?.scrollIntoView({ block: 'nearest' })
}

const clear = () => value.value = props.multiple ? [] : null
</script>

<template>
  <UiField
    :for="id"
    v-bind="{ label, icon, state, message, required, inForm }"
  >
    <button
      :id="id"
      ref="trigger"
      type="button"
      role="combobox"
      aria-haspopup="listbox"
      :aria-expanded="isOpen"
      :aria-controls="`${id}-list`"
      :aria-describedby="`${id}-message`"
      :disabled="closed"
      class="flex min-h-12 min-w-0 flex-1 items-center gap-2 text-start outline-none"
      @click="open"
      @keydown.down.prevent="open"
    >
      <span
        class="min-w-0 flex-1 truncate text-[1.0625rem]"
        :class="text ? 'text-ink' : 'text-hint'"
      >{{ text || placeholder || $t('form.choose') }}</span>
      <UiIcon
        name="chevron-down"
        :size="22"
      />
    </button>
    <button
      v-if="text && !required && !closed"
      type="button"
      :aria-label="$t('common.clear')"
      class="-me-1.5 grid size-9 place-items-center rounded-xl hover:bg-well"
      @click="clear"
    >
      <UiIcon
        name="x"
        :size="20"
      />
    </button>

    <div
      v-if="isOpen"
      ref="panel"
      popover="auto"
      class="fixed inset-x-0 bottom-0 max-h-[75dvh] w-full animate-up flex-col gap-2 rounded-t-[26px] bg-card p-3 pb-[max(12px,env(safe-area-inset-bottom))] text-ink shadow-pop backdrop:bg-[rgb(32_6_56/0.45)] open:flex md:bottom-[var(--bottom)] md:left-[var(--left)] md:right-auto md:top-[var(--top)] md:max-h-[380px] md:w-[var(--width)] md:rounded-[20px] md:p-2 md:line-inset md:backdrop:bg-transparent"
      @toggle="($event as ToggleEvent).newState === 'closed' && shut(false)"
    >
      <label
        v-if="all.length > 7"
        class="flex shrink-0 items-center gap-2.5 rounded-control bg-page px-3.5 text-mute"
      >
        <UiIcon name="search" />
        <input
          ref="search"
          v-model="term"
          type="search"
          :placeholder="$t('common.search')"
          :aria-label="$t('common.search')"
          class="h-12 w-full bg-transparent text-ink outline-none"
          @keydown.down.prevent="move(1)"
          @keydown.up.prevent="move(-1)"
          @keydown.enter.prevent="pick(shown[at])"
        >
      </label>
      <ul
        :id="`${id}-list`"
        role="listbox"
        :aria-multiselectable="multiple"
        class="min-h-0 overflow-y-auto"
      >
        <li
          v-for="(option, index) in shown"
          :key="option.value"
          ref="rows"
          role="option"
          :aria-selected="chosen.includes(option.value)"
          class="flex min-h-13 cursor-pointer items-center gap-3 rounded-control px-3 font-bold aria-selected:text-brand"
          :class="index === at ? 'bg-well' : ''"
          @pointermove="at = index"
          @click="pick(option)"
        >
          <UiIcon
            v-if="option.icon"
            :name="option.icon"
            :size="28"
            class="text-brand"
          />
          <span class="flex-1">{{ option.label }}</span>
          <UiIcon
            v-if="chosen.includes(option.value)"
            name="check"
          />
        </li>
        <li
          v-if="!shown.length"
          class="p-4 text-center text-mute"
        >
          {{ $t(remote.loading.value ? 'common.loading' : 'common.nothing') }}
        </li>
      </ul>
    </div>
  </UiField>
</template>
