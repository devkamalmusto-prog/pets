<script setup lang="ts">
import type { Branch, WorkingHours } from '#layers/core/shared/types/directory'

const props = defineProps<{ organizationId: string, branch: Branch | null }>()
const open = defineModel<boolean>({ required: true })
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
  open.value = false
  emit('saved')
}
</script>

<template>
  <UiDialog
    v-model="open"
    wide
    :title="$t(branch ? 'org.branch_edit' : 'org.branch_add')"
  >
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
        <OrgHours />
        <UiToggle
          v-if="!branch?.is_main"
          name="is_main"
          icon="star"
          :label="$t('org.branch_main')"
        />
      </template>
      <div class="flex gap-2">
        <UiButton
          v-if="step"
          tone="line"
          @click="step = 0"
        >
          {{ $t('common.back') }}
        </UiButton>
        <UiButton
          type="submit"
          class="flex-1"
          :icon="step ? 'check' : undefined"
          :disabled="!form.ready.value"
        >
          {{ $t(step ? 'common.save' : 'common.next') }}
        </UiButton>
      </div>
    </UiForm>
  </UiDialog>
</template>
