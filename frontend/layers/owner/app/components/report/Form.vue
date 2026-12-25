<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

/** Two steps, because the owner is in a hurry: where and when, then what helps. */
const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const step = ref(0)
const steps = computed(() => [{ label: t('report.step_where'), icon: 'map-pin' }, { label: t('report.step_more'), icon: 'notebook-pen' }])
const form = useForm({
  to: () => ownerApi.reportLost(props.pet.id),
  initial: () => ({ last_seen_at: minuteNow(), ...addressFields(props.pet.address), notes: '', reward: '' }),
  required: ['last_seen_at', 'governorate_id', 'location'],
  shape: values => ({ ...values, last_seen_at: values.last_seen_at ? new Date(values.last_seen_at).toISOString() : null }),
})
const ready = computed(() => form.stepReady(['last_seen_at', 'governorate_id', 'city_id', 'location']))

async function next() {
  if (step.value === 0) return void (step.value = 1)
  if (await form.submit({ title: t('report.ask', { name: props.pet.name }), body: t('report.ask_body'), yes: t('report.yes'), icon: 'siren', tone: 'red' })) emit('saved')
}
</script>

<template>
  <UiPanel>
    <UiSteps
      :steps="steps"
      :at="step"
    />
    <UiForm
      :form="form"
      @submit="next"
    >
      <template v-if="step === 0">
        <UiText
          name="last_seen_at"
          type="datetime-local"
          icon="clock"
          :max="minuteNow()"
          :label="$t('lost.last_seen')"
        />
        <UiPlace
          pin
          :pin-label="$t('report.where')"
        />
      </template>
      <template v-else>
        <UiArea
          name="notes"
          :rows="3"
          :length="1000"
          :label="$t('report.notes')"
          :placeholder="$t('report.notes_hint')"
        />
        <UiText
          name="reward"
          icon="gift"
          :length="120"
          :label="$t('lost.reward')"
        />
        <p class="flex items-center gap-3 rounded-tile bg-well p-4 font-bold text-brand">
          <UiIcon
            name="phone"
            :size="32"
          />
          {{ $t(pet.qr.privacy.lost_show_phone ? 'report.phone_shown' : 'report.phone_hidden') }}
        </p>
      </template>
      <div class="flex gap-2">
        <UiButton
          v-if="step"
          tone="line"
          size="lg"
          @click="step = 0"
        >
          {{ $t('common.back') }}
        </UiButton>
        <UiButton
          type="submit"
          size="lg"
          class="flex-1"
          :tone="step ? 'red' : 'brand'"
          :icon="step ? 'siren' : undefined"
          :disabled="step ? !form.ready.value : !ready"
        >
          {{ $t(step ? 'report.publish' : 'common.next') }}
        </UiButton>
      </div>
    </UiForm>
  </UiPanel>
</template>
