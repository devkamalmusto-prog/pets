<script setup lang="ts">
import type { ReferenceField } from '#layers/admin/shared/types/admin'
import type { GroupForm } from '#layers/admin/shared/types/control'
import type { Look } from '#layers/core/shared/types/setup'

/** One group of settings, drawn from what the API says about it. A saved change shows everywhere at once. */
const props = defineProps<{ group: GroupForm }>()
const emit = defineEmits<{ saved: [] }>()
const { t, te } = useI18n()
const { number } = useFormat()
const setup = useSetup()
const act = useAct()

const form = useForm<Record<string, unknown>>({
  to: () => controlApi.group(props.group.key),
  method: 'put',
  initial: () => filledFields(props.group.fields, props.group.values),
  required: plainRequired(props.group.fields),
})

const parts = FORM_PARTS[props.group.key]
const part = useTab(() => Object.keys(parts ?? { all: 0 }), 'tab')
const tabs = computed(() => Object.entries(parts ?? {}).map(([key, { icon }]) => ({ key, icon, label: t(`control.tab.${key}`) })))
const fields = computed(() => parts ? props.group.fields.filter(field => parts[part.value]!.fields.includes(field.name)) : props.group.fields)

/** Numbered fields, such as the third colour of the codes, share one name. */
function label(name: string) {
  const [, plain, at] = /^(\w+)_(\d+)$/.exec(name) ?? []
  return at && te(`control.field.${plain}_n`) ? t(`control.field.${plain}_n`, { n: number(Number(at)) }) : t(`control.field.${name}`)
}
const hint = ({ name, type, between }: ReferenceField) => te(`control.hint.${name}`)
  ? t(`control.hint.${name}`)
  : type === 'place' ? t('admin.place_hint') : type === 'number' && between ? t('control.between', { from: number(between[0]), to: number(between[1]) }) : undefined

const PLACES = { site: MENU_LINKS.site, footer: MENU_LINKS.site, owner: MENU_LINKS.owner, vet: MENU_LINKS.vet, doors: DOOR_LINKS } as Record<string, Record<string, readonly [string, string]>>
const choice = (key: string, { name }: ReferenceField) => name === 'sections'
  ? { label: t(`control.section.${key}`), icon: PLACE_ICONS[key] }
  : { label: t(name === 'doors' ? `home.doors.${key}` : `nav.${key}`), icon: PLACES[name]?.[key]?.[1] }

/** Sizes come out of their inputs as text. */
const look = computed(() => Object.fromEntries(Object.entries(form.values).map(([name, value]) => [name, String(value).startsWith('#') ? value : Number(value)])) as Look)
if (props.group.key === 'look') {
  watch(look, now => setup.preview(now))
  onBeforeUnmount(() => setup.preview())
}

const name = computed(() => t(`control.group.${props.group.key}`))
async function save() {
  if (!await form.submit({ title: t('control.save_ask', { name: name.value }), body: t(props.group.key === 'service' && form.values.closed ? 'control.close_body' : 'control.save_body'), yes: t('common.yes_save'), icon: props.group.icon })) return
  await setup.reload()
  emit('saved')
}
async function reset() {
  if (!await act({ method: 'delete', to: controlApi.group(props.group.key), ask: { title: t('control.reset_ask', { name: name.value }), body: t('control.reset_body'), yes: t('control.reset_yes'), icon: 'undo-2', tone: 'red' } })) return
  await setup.reload()
  emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiTabs
      v-if="parts"
      v-model="part"
      :tabs="tabs"
      :label="name"
    />
    <div
      class="grid items-start gap-6"
      :class="{ 'lg:grid-cols-[1.4fr_1fr]': group.key === 'look' }"
    >
      <AdminFields
        :key="part"
        :fields="fields"
        :label="label"
        :choice="choice"
        :hint="hint"
        :pictures="group.pictures"
        :class="{ 'md:grid-cols-1!': fields.length === 1 }"
      />
      <AdminLookPreview
        v-if="group.key === 'look'"
        :look="look"
      />
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2">
      <UiButton
        v-if="group.changed.length"
        tone="ghost"
        icon="undo-2"
        @click="reset"
      >
        {{ $t('control.reset') }}
      </UiButton>
      <UiActions
        class="flex-1"
        icon="check"
        :ready="form.ready.value && form.dirty.value"
        :label="$t('common.save')"
      />
    </div>
  </UiForm>
</template>
