<script setup lang="ts">
import { UiArea, UiText } from '#components'
import type { ReferenceField, ReferenceList, ReferenceRow } from '#layers/admin/shared/types/admin'

/** The form of any managed list, drawn from the fields the API describes. */
const props = defineProps<{ list: ReferenceList, row: ReferenceRow | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t, te, locales } = useI18n()

const EMPTY: Partial<Record<ReferenceField['type'], unknown>> = { toggle: false, choices: [], number: null, money: null, date: null, pin: null, reference: null, choice: null }
const form = useForm<Record<string, unknown>>({
  to: () => props.row ? adminApi.row(props.list.key, props.row.id) : adminApi.addRow(props.list.key),
  method: props.row ? 'put' : 'post',
  initial: () => Object.fromEntries(props.list.fields.map(field => [
    field.name,
    props.row?.[field.name] ?? (field.type.startsWith('translated') ? {} : field.type in EMPTY ? structuredClone(EMPTY[field.type]) : ''),
  ])),
  required: props.list.fields.filter(field => field.required && field.type !== 'toggle' && !field.type.startsWith('translated')).map(field => field.name),
})

/** How each plain field is typed. */
const INPUTS: Partial<Record<ReferenceField['type'], { type: 'text' | 'number' | 'date', mode?: 'numeric' | 'decimal', icon: string }>> = {
  text: { type: 'text', icon: 'pencil' },
  number: { type: 'number', mode: 'numeric', icon: 'hash' },
  money: { type: 'number', mode: 'decimal', icon: 'circle-dollar-sign' },
  date: { type: 'date', icon: 'calendar-days' },
}
/** Words open the form, so both languages stand side by side. Switches close it. */
const turn = ({ type }: ReferenceField) => type.startsWith('translated') ? 0 : type === 'toggle' ? 2 : 1
const fields = computed(() => [...props.list.fields].sort((a, b) => turn(a) - turn(b)))
const label = (name: string) => t(`admin.field.${name}`)
/** Choices carry the words of the part they belong to: permissions, record kinds, texts of the site, tag shapes. */
const wordOf = (choice: string) => [`admin.permission.${choice.replace('.', '_')}`, `record.kinds.${choice}`, `admin.key.${choice}`, `tag.shape.${choice}`].filter(key => te(key)).map(key => t(key))[0] ?? choice
const optionsOf = (field: ReferenceField) => (field.choices ?? []).map(value => ({ value, label: wordOf(value) }))
const pictures = Object.keys(icons).map(name => ({ value: name, label: name, icon: name }))

const translated = (field: ReferenceField, code: string) => (form.values[field.name] as Record<string, string> | null)?.[code] ?? ''
const translate = (field: ReferenceField, code: string, text: unknown) => form.change(field.name, { ...(form.values[field.name] as object), [code]: String(text ?? '') })
const spoken = computed(() => props.list.fields.filter(field => field.required && field.type.startsWith('translated')).every(field => translated(field, 'ar').trim()))

async function save() {
  if (!await form.submit({ title: t(props.row ? 'admin.row_save' : 'admin.row_add', { list: t(`admin.list.${props.list.key}`) }), yes: t(props.row ? 'common.yes_save' : 'common.yes_add'), icon: 'list-checks' })) return
  emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <template
        v-for="field in fields"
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
            :hint="form.status(field.name).state === 'bad' ? form.status(field.name).message : undefined"
            @update:model-value="translate(field, language.code, $event)"
          />
        </template>
        <UiToggle
          v-else-if="field.type === 'toggle'"
          :name="field.name"
          :label="label(field.name)"
        />
        <UiPin
          v-else-if="field.type === 'pin'"
          :name="field.name"
          class="md:col-span-2"
          :label="label(field.name)"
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
          :options="field.type === 'icon' ? pictures : optionsOf(field)"
          :multiple="field.type === 'choices'"
          :disabled="!!row && field.name === 'key'"
          icon="list-checks"
          :label="label(field.name)"
        />
        <UiText
          v-else
          :name="field.name"
          v-bind="INPUTS[field.type]"
          :label="label(field.name)"
        />
      </template>
      <UiText
        v-if="row?.slug"
        :model-value="String(row.slug)"
        icon="lock"
        ltr
        disabled
        :label="$t('admin.field.slug')"
      />
    </div>
    <UiActions
      icon="check"
      :ready="form.ready.value && spoken"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
