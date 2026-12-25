<script setup lang="ts">
import type { Reminder } from '#layers/core/shared/types/pets'
import type { useQuery } from '#layers/core/app/composables/useQuery'

defineProps<{ reminders: ReturnType<typeof useQuery<Reminder[]>> }>()
defineEmits<{ finish: [row: Reminder] }>()
const { date, due } = useFormat()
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
        :sub="$t(row.is_mandatory ? 'owner.next.mandatory' : 'owner.next.advised')"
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
          @click="$emit('finish', row)"
        >
          {{ $t('common.done') }}
        </UiButton>
      </UiRow>
    </UiRows>
  </UiAsync>
</template>
