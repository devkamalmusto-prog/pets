<script setup lang="ts">
import type { ChannelKey, ChannelValues, Messaging } from '#layers/admin/shared/types/messaging'

/** Connects one way of sending: mail server, SMS company or Firebase. Saved settings work at once. */
const props = defineProps<{ channel: ChannelKey, messaging: Messaging }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()

const { fields } = CHANNELS[props.channel]
const saved = props.messaging[props.channel]
const form = useForm<ChannelValues>({
  to: () => adminApi.channel(props.channel),
  method: 'put',
  initial: () => ({
    enabled: !!saved.enabled,
    ...Object.fromEntries(fields.map(field => [field.name, saved[field.name] ?? ''])),
    ...(props.channel === 'push' ? { service_account: null } : {}),
  }),
})
watch(() => form.values.enabled, on => fields.filter(field => field.needed).forEach(field => form.require(field.name, !!on || field.needed === 'always')), { immediate: true })

const optionsOf = (field: ChannelField) => field.choices!.map(value => ({ value, label: t(`messaging.choice.${value}`) }))
const hintOf = (field: ChannelField) => field.secret && saved[`has_${field.name}`] ? t('messaging.secret_saved') : t(`messaging.hint.${field.name}`)

async function save() {
  if (await form.submit({ title: t(`messaging.save_${props.channel}`), body: t('messaging.save_body'), yes: t('common.yes_save'), icon: CHANNELS[props.channel].icon })) emit('saved')
}
</script>

<template>
  <div class="grid items-start gap-6 lg:grid-cols-[1.7fr_1fr]">
    <UiForm
      :form="form"
      @submit="save"
    >
      <UiToggle
        name="enabled"
        :icon="CHANNELS[channel].icon"
        :label="$t(`messaging.enable_${channel}`)"
        :hint="$t(`messaging.enable_${channel}_hint`)"
      />
      <AdminFirebaseFile
        v-if="channel === 'push'"
        :form="form"
        :saved="saved"
      />
      <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
        <template
          v-for="field in fields"
          :key="field.name"
        >
          <UiSelect
            v-if="field.choices"
            :name="field.name"
            :icon="field.icon"
            :options="optionsOf(field)"
            :label="$t(`messaging.field.${field.name}`)"
          />
          <UiText
            v-else
            :name="field.name"
            :icon="field.icon"
            :type="field.type"
            :mode="field.type === 'number' ? 'numeric' : undefined"
            :ltr="field.name !== 'from_name'"
            :label="$t(`messaging.field.${field.name}`)"
            :hint="hintOf(field)"
          />
        </template>
      </div>
      <UiActions
        icon="check"
        :ready="form.ready.value && form.dirty.value"
        :label="$t('common.save')"
      />
    </UiForm>
    <AdminChannelTest
      :channel="channel"
      :messaging="messaging"
    />
  </div>
</template>
