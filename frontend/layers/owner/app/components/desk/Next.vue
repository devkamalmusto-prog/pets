<script setup lang="ts">
import type { Reminder } from '#layers/core/shared/types/pets'
import type { useQuery } from '#layers/core/app/composables/useQuery'

/** Vaccines and routines by date. A finished one opens the record form with its details in. */
const props = defineProps<{ reminders: ReturnType<typeof useQuery<Reminder[]>>, petId?: string }>()
const { date, due } = useFormat()
const finish = (row: Reminder) => `/app/pets/${row.pet?.id ?? props.petId}/records/new?${new URLSearchParams({ kind: row.kind, title: row.title, ...(row.protocol_id ? { protocol: row.protocol_id } : {}) })}`
const tone = (days: number) => days < 0 ? 'red' : days <= 7 ? 'amber' : 'soft'
</script>

<template>
  <UiAsync
    :loading="reminders.loading.value"
    :error="reminders.error.value"
    :empty="reminders.data.value?.length === 0"
    icon="calendar-check"
    :title="$t('owner.next.none')"
    :body="$t('owner.next.none_body')"
    @retry="reminders.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in reminders.data.value"
        :key="row.id"
        :icon="row.icon"
        :title="row.title"
        :sub="[row.pet?.name, $t(row.is_mandatory ? 'owner.next.mandatory' : 'owner.next.advised')].filter(Boolean).join(' · ')"
        :when="date(row.due_on)"
        :tone="row.days_left < 0 ? 'red' : undefined"
      >
        <template #state>
          <UiTag
            :tone="tone(row.days_left)"
            icon="clock"
          >
            {{ due(row.days_left) }}
          </UiTag>
        </template>
        <UiButton
          tone="mint"
          size="sm"
          icon="check"
          :to="finish(row)"
        >
          {{ $t('common.done') }}
        </UiButton>
      </UiRow>
    </UiRows>
  </UiAsync>
</template>
