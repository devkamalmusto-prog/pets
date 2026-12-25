<script setup lang="ts">
import type { Desk } from '#layers/core/shared/types/clinic'

/** When the desk works and how it takes bookings. */
const props = defineProps<{ desk: Desk }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { date } = useFormat()
const LENGTHS = [10, 15, 20, 30, 45, 60, 90, 120]
const TABS = [['hours', 'clock'], ['rules', 'sliders-horizontal'], ['off', 'moon']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`desk.settings.${key}`) })))
const form = useForm({
  to: () => deskApi.one(props.desk.id),
  method: 'put',
  initial: () => ({
    is_open: props.desk.is_open,
    confirms_itself: props.desk.confirms_itself,
    slot_minutes: props.desk.slot_minutes as number | string,
    capacity: props.desk.capacity,
    days_ahead: props.desk.days_ahead,
    notice_hours: props.desk.notice_hours,
    days_off: [...props.desk.days_off],
    note: props.desk.note ?? '',
    hours: { ...props.desk.hours },
  }),
  required: ['slot_minutes', 'capacity', 'days_ahead'],
  shape: ({ slot_minutes, ...values }) => ({ ...values, slot_minutes: Number(slot_minutes) }),
})
const { values } = form
const off = ref('')
function addDay() {
  if (off.value && !values.days_off.includes(off.value)) form.change('days_off', [...values.days_off, off.value].sort())
  off.value = ''
}
async function save() {
  if (await form.submit({ title: t(values.is_open ? 'desk.settings.ask' : 'desk.settings.ask_closed'), body: values.is_open ? undefined : t('desk.settings.closed_body'), yes: t('common.yes_save'), icon: 'settings' })) emit('saved')
}
</script>

<template>
  <UiForm
    :form="form"
    @submit="save"
  >
    <UiToggle
      name="is_open"
      icon="calendar-check"
      :label="$t('desk.settings.is_open')"
      :hint="$t('desk.settings.is_open_hint')"
    />
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.desk_settings')"
    />
    <PlaceHours
      v-if="tab === 'hours'"
      name="hours"
    />
    <template v-else-if="tab === 'rules'">
      <UiToggle
        name="confirms_itself"
        icon="badge-check"
        :label="$t('desk.settings.confirms_itself')"
        :hint="$t('desk.settings.confirms_itself_hint')"
      />
      <div class="grid gap-x-4 gap-y-3 md:grid-cols-2">
        <UiSelect
          :model-value="String(values.slot_minutes)"
          icon="clock"
          :label="$t('desk.settings.slot_minutes')"
          :options="LENGTHS.map(n => ({ value: String(n), label: $t('booking.minutes', { n }, n) }))"
          @update:model-value="$event && form.change('slot_minutes', Number($event))"
        />
        <UiCount
          name="capacity"
          :max="20"
          :label="$t('desk.settings.capacity')"
          :hint="$t('desk.settings.capacity_hint')"
        />
        <UiText
          name="days_ahead"
          type="number"
          mode="numeric"
          icon="calendar-days"
          :label="$t('desk.settings.days_ahead')"
        />
        <UiText
          name="notice_hours"
          type="number"
          mode="numeric"
          icon="alarm-clock-check"
          :label="$t('desk.settings.notice_hours')"
          :hint="$t('desk.settings.notice_hours_hint')"
        />
      </div>
      <UiArea
        name="note"
        :rows="2"
        :length="300"
        :label="$t('desk.settings.note')"
        :placeholder="$t('desk.settings.note_hint')"
      />
    </template>
    <template v-else>
      <div class="flex items-end gap-2">
        <UiText
          v-model="off"
          type="date"
          icon="moon"
          class="flex-1"
          :min="dayFrom()"
          :label="$t('desk.settings.day_off')"
        />
        <UiButton
          icon="plus"
          size="lg"
          tone="soft"
          :disabled="!off"
          :label="$t('common.add')"
          @click="addDay"
        />
      </div>
      <ul
        v-if="values.days_off.length"
        class="flex flex-wrap gap-2"
      >
        <li
          v-for="one in values.days_off"
          :key="one"
          class="flex items-center gap-1 rounded-xl bg-page ps-3 font-bold"
        >
          {{ date(one) }}
          <UiButton
            tone="ghost"
            size="sm"
            icon="x"
            :label="$t('common.delete')"
            @click="form.change('days_off', values.days_off.filter(day => day !== one))"
          />
        </li>
      </ul>
      <UiEmpty
        v-else
        icon="sun"
        :title="$t('desk.settings.no_days_off')"
      />
    </template>
    <UiActions
      icon="check"
      :ready="form.ready.value"
      :label="$t('common.save')"
    />
  </UiForm>
</template>
