<script setup lang="ts">
import type { Host } from '#layers/core/shared/types/hosting'

/** The home someone opens to other people's pets. */
const props = defineProps<{ host: Host | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { me } = useSession()
const STEPS = [['about', 'house-heart'], ['place', 'map-pin'], ['photos', 'camera']] as const
const step = ref(0)
const steps = computed(() => STEPS.map(([key, icon]) => ({ icon, label: t(`host.step.${key}`) })))
const form = useForm({
  to: () => hostingApi.me,
  method: 'put',
  initial: () => ({
    is_open: props.host?.is_open ?? true,
    about: props.host?.about ?? '',
    species: props.host?.species ?? [],
    comforts: props.host?.comforts ?? [],
    max_pets: props.host?.max_pets ?? 1,
    price_per_day: props.host?.price_per_day ?? null as number | null,
    attachments: props.host?.photos.map(photo => photo.id) ?? [],
    ...addressFields(props.host?.address ?? me.value?.address),
  }),
  required: ['governorate_id', 'max_pets'],
})
const ready = computed(() => step.value === 1 ? !!form.values.governorate_id : step.value === 2 ? form.ready.value : true)
async function save() {
  if (step.value < 2) return void step.value++
  if (await form.submit({ title: t(form.values.is_open ? 'host.save_ask' : 'host.save_closed_ask'), yes: t('common.yes_save'), icon: 'house-heart' })) {
    step.value = 0
    emit('saved')
  }
}
</script>

<template>
  <UiSteps
    :steps="steps"
    :at="step"
  />
  <UiForm
    :form="form"
    @submit="save"
  >
    <template v-if="step === 0">
      <UiToggle
        name="is_open"
        icon="house-heart"
        :label="$t('host.is_open')"
        :hint="$t('host.is_open_hint')"
      />
      <UiArea
        name="about"
        :rows="3"
        :length="1000"
        :label="$t('host.about')"
        :placeholder="$t('host.about_hint')"
      />
      <div class="grid items-start gap-x-4 gap-y-1.5 md:grid-cols-2">
        <UiSelect
          name="species"
          list="species"
          icon="paw-print"
          multiple
          :label="$t('host.species')"
          :placeholder="$t('host.any_species')"
        />
        <UiSelect
          name="comforts"
          icon="house"
          multiple
          :label="$t('host.comforts')"
          :placeholder="$t('host.comforts_hint')"
          :options="COMFORTS.map(([value, icon]) => ({ value, icon, label: $t(`mark.${value}`) }))"
        />
        <UiText
          name="price_per_day"
          type="number"
          mode="numeric"
          icon="banknote"
          :label="$t('host.price')"
          :hint="$t('host.price_hint')"
        />
        <UiCount
          name="max_pets"
          :max="30"
          :label="$t('host.max_pets')"
        />
      </div>
    </template>
    <UiPlace
      v-else-if="step === 1"
      pin
      street
      :pin-label="$t('host.pin')"
    />
    <UiFiles
      v-else
      name="attachments"
      collection="host"
      :max="8"
      :current="host?.photos"
      :label="$t('host.photos')"
    />
    <UiActions
      :back="step > 0"
      :icon="step === 2 ? 'check' : undefined"
      :ready="ready"
      :label="$t(step === 2 ? 'common.save' : 'common.next')"
      @back="step--"
    />
  </UiForm>
</template>
