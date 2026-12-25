<script setup lang="ts">
import { UiArea, UiText } from '#components'
import type { Media } from '#layers/core/shared/types/api'
import type { ReferenceField } from '#layers/admin/shared/types/admin'

/** Inputs drawn from the fields the API describes. Used by every managed list and every group of settings. */
const props = defineProps<{
  fields: ReferenceField[]
  label: (name: string) => string
  /** How a choice is shown. */
  choice: (choice: string, field: ReferenceField) => { label: string, icon?: string }
  hint?: (field: ReferenceField) => string | undefined
  pictures?: Record<string, Media>
  /** Fields that cannot change any more. */
  locked?: string[]
}>()
const form = inject(FORM)!
const { locales } = useI18n()

/** How each plain field is typed. */
const INPUTS: Partial<Record<ReferenceField['type'], { type: 'text' | 'number' | 'date' | 'url', mode?: 'numeric' | 'decimal', icon: string, ltr?: boolean }>> = {
  text: { type: 'text', icon: 'pencil' },
  number: { type: 'number', mode: 'numeric', icon: 'hash' },
  money: { type: 'number', mode: 'decimal', icon: 'circle-dollar-sign' },
  date: { type: 'date', icon: 'calendar-days' },
  link: { type: 'url', icon: 'link' },
  place: { type: 'text', icon: 'link', ltr: true },
}
/** Words come first, so both languages stand side by side. Switches close the form. */
const turn = ({ type }: ReferenceField) => type.startsWith('translated') ? 0 : type === 'toggle' ? 2 : 1
const ordered = computed(() => [...props.fields].sort((a, b) => turn(a) - turn(b)))
const optionsOf = (field: ReferenceField) => (field.choices ?? []).map(value => ({ value, ...props.choice(value, field) }))
const shapes = Object.keys(icons).map(name => ({ value: name, label: name, icon: name }))

const translated = (field: ReferenceField, code: string) => (form.values[field.name] as Record<string, string> | null)?.[code] ?? ''
const translate = (field: ReferenceField, code: string, text: unknown) => form.change(field.name, { ...(form.values[field.name] as object | null), [code]: String(text ?? '') })
const pictureOf = (field: ReferenceField) => props.pictures?.[String(form.values[field.name])] ?? null
</script>

<template>
  <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
    <template
      v-for="field in ordered"
      :key="field.name"
    >
      <template v-if="field.type.startsWith('translated')">
        <component
          :is="field.type === 'translated' ? UiText : UiArea"
          v-for="language in locales"
          :key="language.code"
          :model-value="translated(field, language.code)"
          icon="languages"
          :rows="field.name === 'body' ? 8 : 5"
          :label="`${label(field.name)} (${language.name})`"
          :hint="form.status(field.name).state === 'bad' ? form.status(field.name).message : hint?.(field)"
          @update:model-value="translate(field, language.code, $event)"
        />
      </template>
      <UiToggle
        v-else-if="field.type === 'toggle'"
        :name="field.name"
        :label="label(field.name)"
        :hint="hint?.(field)"
      />
      <UiPin
        v-else-if="field.type === 'pin'"
        :name="field.name"
        class="md:col-span-2"
        :label="label(field.name)"
      />
      <UiOrder
        v-else-if="field.type === 'order'"
        :name="field.name"
        :options="optionsOf(field)"
        :label="label(field.name)"
        :hint="hint?.(field)"
      />
      <UiColor
        v-else-if="field.type === 'color'"
        :name="field.name"
        :label="label(field.name)"
        :hint="hint?.(field)"
      />
      <UiPhoto
        v-else-if="field.type === 'picture'"
        :name="field.name"
        collection="site"
        :current="pictureOf(field)"
        :label="label(field.name)"
        :hint="hint?.(field)"
      />
      <UiSelect
        v-else-if="field.type === 'reference'"
        :name="field.name"
        :list="field.options"
        icon="network"
        :label="label(field.name)"
      />
      <UiSelect
        v-else-if="field.type === 'choice' || field.type === 'choices' || field.type === 'icon'"
        :name="field.name"
        :options="field.type === 'icon' ? shapes : optionsOf(field)"
        :multiple="field.type === 'choices'"
        :disabled="locked?.includes(field.name)"
        icon="list-checks"
        :label="label(field.name)"
      />
      <UiText
        v-else
        :name="field.name"
        v-bind="INPUTS[field.type]"
        :label="label(field.name)"
        :hint="hint?.(field)"
      />
    </template>
    <slot />
  </div>
</template>
