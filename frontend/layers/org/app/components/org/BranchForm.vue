<script setup lang="ts">
import type { Branch, WorkingHours } from '#layers/core/shared/types/directory'

const props = defineProps<{ organizationId: string, branch: Branch | null }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const step = ref(0)
const steps = computed(() => [{ label: t('org.branch_place'), icon: 'map-pin' }, { label: t('directory.hours'), icon: 'clock' }])
const form = useForm({
  to: () => props.branch ? orgApi.branch(props.organizationId, props.branch.id) : orgApi.branches(props.organizationId),
  method: props.branch ? 'put' : 'post',
  initial: () => ({
    name: props.branch?.name ?? '',
    phone: props.branch?.phone ?? '',
    is_main: props.branch?.is_main ?? false,
    working_hours: (props.branch?.working_hours ?? {}) as WorkingHours,
    ...addressFields(props.branch?.address),
  }),
  required: ['governorate_id'],
})
async function save() {
  if (step.value === 0) return void (step.value = 1)
  if (!await form.submit({ title: t('org.branch_save'), yes: t('common.yes_save'), icon: 'map-pin' })) return
  emit('saved')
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
      <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
        <UiText
          name="name"
          icon="building-2"
          :length="80"
          :label="$t('org.branch_name')"
        />
        <UiText
          name="phone"
          type="tel"
          icon="phone"
          :label="$t('org.phone')"
        />
      </div>
      <UiPlace pin />
    </template>
    <template v-else>
      <PlaceHours name="working_hours" />
      <UiToggle
        v-if="!branch?.is_main"
        name="is_main"
        icon="star"
        :label="$t('org.branch_main')"
      />
    </template>
    <UiActions
      :back="!!step"
      :icon="step ? 'check' : undefined"
      :ready="form.ready.value"
      :label="$t(step ? 'common.save' : 'common.next')"
      @back="step = 0"
    />
  </UiForm>
</template>
