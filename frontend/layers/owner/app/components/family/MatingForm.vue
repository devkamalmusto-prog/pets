<script setup lang="ts">
import type { Mating } from '#layers/core/shared/types/family'
import type { Pet } from '#layers/core/shared/types/pets'

/** A mating of the past or one that is planned. With the other keeper's word it stands in both trees. */
const props = defineProps<{ pet: Pet, mating?: Mating | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { join } = useFormat()
const act = useAct()

const WAYS = [['code', 'qr-code'], ['mine', 'paw-print'], ['find', 'search']] as const
const way = ref<'code' | 'mine' | 'find'>('code')
const other = computed(() => props.pet.gender === 'male' ? 'female' : 'male')
const mine = useQuery(() => ownerPets, { client: true, when: () => way.value === 'mine', query: () => ({ per_page: 50 }) })
const open = useList(() => openApi.pets, { client: true, when: () => way.value === 'find', query: () => ({ seeks_mate: 1, species_id: props.pet.species.id, gender: other.value, per_page: 12 }) })
const choices = computed(() => (way.value === 'mine' ? mine.data.value ?? [] : open.items.value)
  .filter(one => one.id !== props.pet.id && one.species.id === props.pet.species.id && one.gender === other.value)
  .map(one => ({ value: one.id, label: one.name, icon: one.species.icon, media: one.photo })))
const form = useForm({
  to: () => props.mating ? ownerApi.mating(props.mating.id) : ownerApi.addMating(props.pet.id),
  method: props.mating ? 'put' : 'post',
  initial: () => ({ mate_code: '', mate_id: null as string | null, met_on: props.mating?.met_on ?? dayFrom(), note: props.mating?.note ?? '', accept_kinship: false }),
  shape: ({ mate_code, mate_id, ...rest }) => ({ ...rest, ...(props.mating ? {} : way.value === 'code' ? { mate_code } : { mate_id }) }),
})
watchEffect(() => {
  form.require('mate_code', !props.mating && way.value === 'code')
  form.require('mate_id', !props.mating && way.value !== 'code')
})
async function save() {
  if (await form.submit({ title: t(props.mating ? 'family.mating_edit' : 'family.mating_ask'), body: t('family.mating_body'), yes: t('common.yes_save'), icon: 'heart' })) return emit('saved')
  if (form.refusal.value?.code !== 'kinship') return
  const { mate_code, mate_id, met_on, note } = form.values
  const again = await act({
    method: 'post',
    to: ownerApi.addMating(props.pet.id),
    body: { met_on, note, ...(way.value === 'code' ? { mate_code } : { mate_id }), accept_kinship: true },
    ask: { title: t('family.kin_title'), body: t('family.kin_body', { names: join(form.refusal.value.meta.common as string[]) }), yes: t('family.kin_yes'), icon: 'triangle-alert', tone: 'amber' },
  })
  if (again) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <template v-if="!mating">
      <UiTabs
        v-model="way"
        :tabs="WAYS.map(([key, icon]) => ({ key, icon, label: $t(`family.mate_by.${key}`) }))"
        :label="$t('family.mating')"
      />
      <UiText
        v-if="way === 'code'"
        name="mate_code"
        icon="qr-code"
        ltr
        :length="8"
        :label="$t('family.mate_code')"
        :hint="$t('family.code_hint')"
      />
      <UiAsync
        v-else
        :loading="mine.loading.value || open.loading.value"
        :error="mine.error.value ?? open.error.value"
        :empty="!choices.length"
        icon="heart"
        :title="$t(`family.no_mate_${way}`)"
      >
        <UiChoice
          name="mate_id"
          :columns="3"
          :wide="6"
          :label="$t('family.mate')"
          :choices="choices"
        />
      </UiAsync>
    </template>
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="met_on"
        type="date"
        icon="calendar-days"
        :label="$t('family.met_on')"
        :hint="$t('family.met_on_hint')"
      />
      <UiText
        name="note"
        icon="notebook-pen"
        :length="300"
        :label="$t('record.notes')"
      />
    </div>
    <UiActions
      icon="heart"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
