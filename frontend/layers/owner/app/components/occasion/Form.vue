<script setup lang="ts">
import type { Occasion, OccasionKind } from '#layers/core/shared/types/occasions'

/** Planning an occasion and changing it: who and what, when and where, then the details. */
const props = defineProps<{ occasion?: Occasion }>()
const emit = defineEmits<{ saved: [occasion: Occasion] }>()
const { t } = useI18n()
const { join } = useFormat()
const { me } = useSession()
const one = props.occasion
const { data: pets } = useQuery(() => ownerApi.pets, { client: true, when: () => !one, query: () => ({ per_page: 50 }) })
const hosts = computed(() => (pets.value ?? []).map(pet => ({ value: pet.id, label: pet.name, icon: pet.species.icon, media: pet.photo })))

const form = useForm({
  to: () => one ? ownerApi.occasion(one.id) : ownerApi.planOccasion,
  method: one ? 'put' : 'post',
  initial: () => ({
    host_pet_id: one?.host.id ?? null as string | null,
    kind: one?.kind ?? null as OccasionKind | null,
    guest_code: '',
    accept_kinship: false,
    title: one?.title ?? '',
    starts_at: toMinute(one?.starts_at) || `${dayFrom(7)}T16:00`,
    ...addressFields(one?.address ?? me.value?.address),
    about: one?.about ?? '',
    photo_id: one?.photo?.id ?? null as string | null,
    is_public: one?.is_public ?? true,
    max_guests: one?.max_guests ? String(one.max_guests) : '',
  }),
  required: [...(one ? [] : ['host_pet_id', 'kind'] as const), 'title', 'starts_at', 'governorate_id'],
  shape: values => ({ ...values, starts_at: fromMinute(values.starts_at), max_guests: values.max_guests ? Number(values.max_guests) : null }),
})
const { values } = form
const isMarriage = computed(() => values.kind === 'marriage')
watch(isMarriage, now => form.require('guest_code', now && !one), { immediate: true })
watch(hosts, now => !values.host_pet_id && now.length === 1 && form.change('host_pet_id', now[0]!.value))

const FIELDS = [...(one ? [] : [['host_pet_id', 'kind', 'guest_code']]), ['title', 'starts_at', 'governorate_id', 'city_id', 'district', 'address', 'location'], ['about', 'photo_id', 'is_public', 'max_guests']]
const STEPS = [...(one ? [] : [['who', 'paw-print']]), ['when', 'calendar-clock'], ['more', 'notebook-pen']] as ['who' | 'when' | 'more', string][]
const at = ref(0)
const step = computed(() => STEPS[at.value]![0])
const last = computed(() => at.value === STEPS.length - 1)
const ready = computed(() => last.value ? form.ready.value : form.stepReady(FIELDS[at.value]!))
/** A name to start from, until the owner writes their own. */
const suggested = ref('')
watch(() => [values.kind, values.host_pet_id], () => {
  const host = hosts.value.find(pet => pet.value === values.host_pet_id)?.label
  if (one || !values.kind || !host || (values.title && values.title !== suggested.value)) return
  suggested.value = t(`occasion.name.${values.kind}`, { name: host })
  form.change('title', suggested.value)
})

const common = computed(() => form.refusal.value?.code === 'kinship' ? join(form.refusal.value.meta.common as string[]) : null)
async function next() {
  if (!last.value) return void at.value++
  const answer = await form.submit({ title: t(one ? 'occasion.save_ask' : 'occasion.new_ask', { title: values.title }), body: common.value ? t('family.kin_body', { names: common.value }) : undefined, yes: t(one ? 'common.yes_save' : 'common.yes_add'), icon: 'party-popper', tone: 'mint' })
  if (answer) emit('saved', answer.data as Occasion)
}
</script>

<template>
  <UiSteps
    :steps="STEPS.map(([key, icon]) => ({ label: $t(`occasion.step.${key}`), icon }))"
    :at="at"
  />
  <UiForm
    :form="form"
    @submit="next"
  >
    <template v-if="step === 'who'">
      <UiChoice
        name="kind"
        :columns="3"
        :wide="6"
        :label="$t('occasion.what')"
        :choices="choicesOf(OCCASION_KINDS, kind => $t(`occasion.kind.${kind}`))"
      />
      <UiChoice
        name="host_pet_id"
        :columns="3"
        :wide="6"
        :label="$t(isMarriage ? 'occasion.first_partner' : 'occasion.which_pet')"
        :choices="hosts"
      />
      <UiText
        v-if="isMarriage"
        name="guest_code"
        icon="qr-code"
        ltr
        :length="8"
        :label="$t('occasion.second_partner')"
        :hint="$t('occasion.guest_code_hint')"
      />
    </template>
    <template v-else-if="step === 'when'">
      <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
        <UiText
          name="title"
          icon="pencil"
          :length="80"
          :label="$t('occasion.title')"
        />
        <UiText
          name="starts_at"
          type="datetime-local"
          icon="calendar-clock"
          :min="minuteNow()"
          :label="$t('occasion.when')"
        />
      </div>
      <UiPlace
        pin
        :pin-label="$t('occasion.pin')"
      />
    </template>
    <template v-else>
      <div class="grid items-start gap-x-4 gap-y-1.5 md:grid-cols-2">
        <UiArea
          name="about"
          :rows="4"
          :length="1000"
          :label="$t('occasion.about')"
        />
        <UiPhoto
          name="photo_id"
          collection="pet"
          :current="one?.photo"
          :label="$t('occasion.photo')"
        />
        <UiToggle
          name="is_public"
          icon="globe"
          :label="$t('occasion.is_public')"
        />
        <UiText
          v-if="!isMarriage"
          name="max_guests"
          type="number"
          mode="numeric"
          icon="users"
          :label="$t('occasion.max_guests')"
        />
      </div>
      <UiToggle
        v-if="common"
        name="accept_kinship"
        icon="triangle-alert"
        :label="$t('occasion.kin_accept', { names: common })"
      />
    </template>
    <UiActions
      :back="at > 0"
      :icon="last ? 'party-popper' : undefined"
      :ready="ready && !(common && !values.accept_kinship)"
      :busy="form.busy.value"
      :label="$t(last ? (one ? 'common.save' : 'occasion.create') : 'common.next')"
      @back="at--"
    />
  </UiForm>
</template>
