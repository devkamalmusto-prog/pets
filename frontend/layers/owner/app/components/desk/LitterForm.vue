<script setup lang="ts">
import type { Mating } from '#layers/core/shared/types/family'
import type { Gender, Pet } from '#layers/core/shared/types/pets'

/** A birth registers every newborn with its own card at once. */
const props = defineProps<{ pet: Pet, /** An agreed mating already names the father. */ mating?: Mating | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { join } = useFormat()
const act = useAct()

interface Newborn { name: string, gender: Gender | null }
const form = useForm({
  to: () => ownerApi.litters(props.pet.id),
  initial: () => ({ born_on: props.mating?.expected_on && props.mating.expected_on < dayFrom() ? props.mating.expected_on : dayFrom(), mating_id: props.mating?.id ?? null, sire_code: '', newborns: [{ name: '', gender: null }] as Newborn[], accept_kinship: false }),
  required: ['born_on'],
})
const { values } = form
const edit = (at: number, part: Partial<Newborn>) => form.change('newborns', values.newborns.map((row, index) => index === at ? { ...row, ...part } : row))
const named = computed(() => values.newborns.length > 0 && values.newborns.every(row => row.name.trim()))

function finish() {
  emit('saved')
}
async function save() {
  const answer = await form.submit({ title: t('family.birth_ask', { n: values.newborns.length }, values.newborns.length), body: t('family.birth_body'), yes: t('common.yes_add'), icon: 'baby' })
  if (answer) return finish()
  // The parents share close ancestors: the owner decides, knowing who they are.
  if (form.refusal.value?.code !== 'kinship') return

  const common = join(form.refusal.value.meta.common as string[])
  const again = await act({
    method: 'post',
    to: ownerApi.litters(props.pet.id),
    body: { ...values, accept_kinship: true },
    ask: { title: t('family.kin_title'), body: t('family.kin_body', { names: common }), yes: t('family.kin_yes'), icon: 'triangle-alert', tone: 'amber' },
  })
  if (again) finish()
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <div class="grid gap-x-4 md:grid-cols-2">
      <UiText
        name="born_on"
        type="date"
        icon="cake"
        :max="dayFrom()"
        :label="$t('family.born_on')"
      />
      <p
        v-if="mating"
        class="flex items-center gap-3 self-center rounded-2xl bg-page p-3 font-bold"
      >
        <UiAvatar
          :media="mating.male.photo"
          :icon="mating.male.species.icon"
          :size="48"
        />{{ $t('family.father', { name: mating.male.name }) }}
      </p>
      <UiText
        v-else
        name="sire_code"
        icon="qr-code"
        ltr
        :length="8"
        :label="$t('family.sire_code')"
      />
    </div>
    <div
      v-for="(row, index) in values.newborns"
      :key="index"
      class="flex items-start gap-2"
    >
      <div class="grid flex-1 gap-2 sm:grid-cols-2">
        <UiText
          :model-value="row.name"
          icon="baby"
          :length="40"
          :placeholder="$t('family.newborn', { n: index + 1 })"
          @update:model-value="edit(index, { name: String($event ?? '') })"
        />
        <UiChoice
          :model-value="row.gender"
          small
          :columns="2"
          :choices="choicesOf(GENDER_ICONS, key => $t(`pet.${key}`))"
          @update:model-value="edit(index, { gender: $event as Gender | null })"
        />
      </div>
      <UiButton
        v-if="values.newborns.length > 1"
        tone="ghost"
        icon="trash-2"
        class="text-red"
        :label="$t('common.delete')"
        @click="form.change('newborns', values.newborns.filter((_, at) => at !== index))"
      />
    </div>
    <UiButton
      v-if="values.newborns.length < 20"
      tone="soft"
      size="sm"
      icon="plus"
      class="self-start"
      @click="form.change('newborns', [...values.newborns, { name: '', gender: null }])"
    >
      {{ $t('family.add_newborn') }}
    </UiButton>
    <UiActions
      icon="check"
      :ready="form.ready.value && named"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
