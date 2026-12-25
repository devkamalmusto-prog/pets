<script setup lang="ts">
import type { RelativeKind, WrittenRelative } from '#layers/core/shared/types/family'
import type { Pet } from '#layers/core/shared/types/pets'

/** A relative without a card: from before the platform, or one whose owner is unknown. */
const props = defineProps<{ pet: Pet, relative?: WrittenRelative | null, kind: RelativeKind, place?: string | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const one = props.relative

const form = useForm({
  to: () => one ? ownerApi.relative(props.pet.id, one.id) : ownerApi.writeRelative(props.pet.id),
  method: one ? 'put' : 'post',
  initial: () => ({
    name: one?.name ?? '',
    gender: one?.gender ?? null as string | null,
    breed_id: one?.breed?.id ?? props.pet.breed_id,
    photo_id: one?.photo?.id ?? null as string | null,
    birth_year: one?.birth_year ? String(one.birth_year) : '',
    note: one?.note ?? '',
  }),
  required: ['name'],
  shape: values => ({ ...values, kind: props.kind, place: props.place }),
})
async function save() {
  if (await form.submit({ title: t('family.write_ask', { name: form.values.name }), yes: t(one ? 'common.yes_save' : 'common.yes_add'), icon: 'network' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiPhoto
      name="photo_id"
      collection="pet"
      :current="one?.photo"
      :label="$t('family.photo')"
    />
    <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
      <UiText
        name="name"
        icon="paw-print"
        :length="60"
        :label="$t('family.name')"
      />
      <UiText
        name="birth_year"
        type="number"
        mode="numeric"
        icon="cake"
        :length="4"
        :label="$t('family.birth_year')"
      />
      <UiSelect
        name="breed_id"
        list="breeds"
        icon="dna"
        :parent="pet.species.id"
        :label="$t('filters.breed')"
      />
      <UiChoice
        v-if="kind !== 'ancestor'"
        name="gender"
        small
        :columns="2"
        :label="$t('pet.gender')"
        :choices="choicesOf(GENDER_ICONS, key => $t(`pet.${key}`))"
      />
    </div>
    <UiArea
      name="note"
      :rows="2"
      :length="300"
      :label="$t('record.notes')"
      :placeholder="$t('family.note_hint')"
    />
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
