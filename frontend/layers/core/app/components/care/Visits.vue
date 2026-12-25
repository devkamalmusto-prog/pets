<script setup lang="ts">
import type { Appointment } from '#layers/core/shared/types/schedule'

/** The visits of one pet: what is booked, and what has been. */
const props = defineProps<{ petId: string, by: Door, base: string }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { time, due } = useFormat()
const act = useAct()
const api = careApi(props.by, props.petId)
const past = ref(false)
const list = useList(() => api.appointments, { client: true, query: () => ({ status: past.value ? 'past' : null, per_page: 8 }) })

const LOOKS = { scheduled: { icon: 'clock', tone: 'amber' }, done: { icon: 'circle-check', tone: 'mint' }, cancelled: { icon: 'ban', tone: 'soft' } } as const
/** Each side changes what it wrote itself. */
const isMine = (row: Appointment) => (props.by === 'vet') === !!row.by_vet
const cancel = (row: Appointment) => act({
  method: 'post',
  to: api.closeAppointment(row.id),
  body: { status: 'cancelled' },
  ask: { title: t('visit.cancel_ask', { title: row.title }), yes: t('visit.cancel_yes'), icon: 'circle-x', tone: 'red' },
}).then((done) => {
  if (!done) return
  void list.refresh()
  emit('changed')
})
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <UiButton
      :tone="past ? 'brand' : 'line'"
      icon="history"
      :aria-pressed="past"
      @click="past = !past"
    >
      {{ $t('visit.past') }}
    </UiButton>
    <UiButton
      class="ms-auto"
      icon="calendar-plus"
      :to="`${base}/visits/new`"
    >
      {{ $t('visit.new') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="calendar-check"
    :title="$t(past ? 'visit.none_past' : 'visit.none')"
    :body="past ? undefined : $t('visit.none_body')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :icon="row.icon"
        :title="row.title"
        :sub="[$t(`record.kinds.${row.kind}`), row.by_vet ? $t('visit.by_vet', { name: row.by_vet }) : row.doctor?.name].filter(Boolean).join(' · ')"
        :when="time(row.starts_at)"
      >
        <template #state>
          <UiTag
            :tone="row.status === 'scheduled' && row.days_left > 7 ? 'soft' : LOOKS[row.status].tone"
            :icon="LOOKS[row.status].icon"
          >
            {{ row.status === 'scheduled' ? due(row.days_left) : $t(`visit.${row.status}`) }}
          </UiTag>
        </template>
        <template v-if="row.status === 'scheduled'">
          <UiButton
            tone="mint"
            size="sm"
            icon="check"
            :to="`${base}/records/new?visit=${row.id}`"
          >
            {{ $t('visit.finish') }}
          </UiButton>
          <UiButton
            v-if="isMine(row)"
            tone="ghost"
            size="sm"
            icon="pencil"
            :label="$t('common.edit')"
            :to="`${base}/visits/${row.id}`"
          />
          <UiButton
            tone="ghost"
            size="sm"
            icon="x"
            class="text-red"
            :label="$t('visit.cancel')"
            @click="cancel(row)"
          />
        </template>
        <UiButton
          v-else-if="row.record_id"
          tone="soft"
          size="sm"
          icon="clipboard-list"
          :to="`${base}/records/${row.record_id}`"
        >
          {{ $t('visit.record') }}
        </UiButton>
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
