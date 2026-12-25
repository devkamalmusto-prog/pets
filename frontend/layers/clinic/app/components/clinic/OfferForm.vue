<script setup lang="ts">
import type { Offer } from '#layers/core/shared/types/clinic'
import type { RecordKind } from '#layers/core/shared/types/pets'

const props = defineProps<{ desk: string, offer?: Offer | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => props.offer ? deskApi.offer(props.desk, props.offer.id) : deskApi.addOffer(props.desk),
  method: props.offer ? 'put' : 'post',
  initial: () => ({
    name: props.offer?.name ?? '',
    kind: props.offer?.kind ?? 'visit' as RecordKind,
    minutes: props.offer?.minutes ?? 30,
    price_syp: props.offer?.price_syp ?? null as number | null,
    is_active: props.offer?.is_active ?? true,
  }),
  required: ['name', 'kind', 'minutes'],
})
async function save() {
  if (await form.submit({ title: t('desk.service_save', { name: form.values.name }), yes: t('common.yes_save'), icon: 'list-checks' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiChoice
      name="kind"
      small
      :columns="2"
      :wide="4"
      :label="$t('record.kind')"
      :choices="choicesOf(RECORD_KINDS, kind => $t(`record.kinds.${kind}`))"
    />
    <UiText
      name="name"
      icon="pencil"
      :length="80"
      :label="$t('desk.service_name')"
      :placeholder="$t('desk.service_name_hint')"
    />
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="minutes"
        type="number"
        mode="numeric"
        icon="clock"
        :label="$t('desk.service_minutes')"
      />
      <UiText
        name="price_syp"
        type="number"
        mode="numeric"
        icon="banknote"
        :label="$t('desk.service_price')"
        :hint="$t('desk.service_price_hint')"
      />
    </div>
    <UiToggle
      name="is_active"
      icon="eye"
      :label="$t('desk.service_shown')"
      :hint="$t('desk.service_shown_hint')"
    />
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
