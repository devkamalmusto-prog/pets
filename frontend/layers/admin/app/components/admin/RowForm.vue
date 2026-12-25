<script setup lang="ts">
import type { ReferenceList, ReferenceRow } from '#layers/admin/shared/types/admin'

/** The form of any managed list, drawn from the fields the API describes. */
const props = defineProps<{ list: ReferenceList, row: ReferenceRow | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t, te } = useI18n()

const form = useForm<Record<string, unknown>>({
  to: () => props.row ? adminApi.row(props.list.key, props.row.id) : adminApi.addRow(props.list.key),
  method: props.row ? 'put' : 'post',
  initial: () => filledFields(props.list.fields, props.row),
  required: plainRequired(props.list.fields),
})
/** Choices carry the words of the part they belong to: permissions, record kinds, texts of the site, tag shapes. */
const wordOf = (choice: string) => ({ label: [`admin.permission.${choice.replace('.', '_')}`, `record.kinds.${choice}`, `admin.key.${choice}`, `tag.shape.${choice}`].filter(key => te(key)).map(key => t(key))[0] ?? choice })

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
    <AdminFields
      :fields="list.fields"
      :label="name => $t(`admin.field.${name}`)"
      :choice="wordOf"
      :hint="field => field.type === 'place' ? $t('admin.place_hint') : undefined"
      :pictures="row?.pictures"
      :locked="row ? ['key'] : []"
    >
      <UiText
        v-if="row?.slug"
        :model-value="String(row.slug)"
        icon="lock"
        ltr
        disabled
        :label="$t('admin.field.slug')"
      />
    </AdminFields>
    <UiActions
      icon="check"
      :ready="form.ready.value && spokenInFull(list.fields, form.values)"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
