<script setup lang="ts">
import type { AppRelease } from '#layers/admin/shared/types/control'

/** Publishes a version of the phone app, or changes what an old one may still do. */
const props = defineProps<{ release: AppRelease | null, platform?: 'android' | 'ios' }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()

const HINTS = new Set(['notes', 'version', 'link', 'is_required', 'is_stopped'])
const form = useForm<Record<string, unknown>>({
  to: () => props.release ? controlApi.release(props.release.id) : controlApi.releases as never,
  method: props.release ? 'put' : 'post',
  initial: () => filledFields(RELEASE_FIELDS, props.release ? { ...props.release } : { platform: props.platform ?? 'android' }),
  required: plainRequired(RELEASE_FIELDS),
})

async function save() {
  const closes = form.values.is_required || form.values.is_stopped
  if (!await form.submit({ title: t(props.release ? 'control.release.save_ask' : 'control.release.add_ask', { version: form.values.version }), body: t(closes ? 'control.release.closes' : 'control.release.offers'), yes: t(props.release ? 'common.yes_save' : 'common.yes_add'), icon: 'smartphone' })) return
  emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <AdminFields
      :fields="RELEASE_FIELDS"
      :label="name => $t(`control.release.field.${name}`)"
      :choice="key => ({ label: $t(`control.release.${key}`) })"
      :hint="({ name }) => HINTS.has(name) ? $t(`control.release.hint.${name}`) : undefined"
    />
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t(release ? 'common.save' : 'control.release.publish')"
    />
  </UiForm>
</template>
