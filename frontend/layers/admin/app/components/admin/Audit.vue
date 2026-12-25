<script setup lang="ts">
import type { AuditEntry } from '#layers/admin/shared/types/admin'

const { t, te } = useI18n()
const { time } = useFormat()
const term = ref('')
const list = useList(() => adminApi.audit, { client: true, query: () => ({ q: term.value, per_page: 12 }) })
const ICONS: Record<string, string> = { created: 'plus', updated: 'pencil', deleted: 'trash-2', restored: 'undo-2', purged: 'triangle-alert' }
const reading = shallowRef<AuditEntry | null>(null)
const title = (row: AuditEntry) => {
  const known = (group: string, key: string) => te(`admin.${group}.${key}`) ? t(`admin.${group}.${key}`) : key
  return `${known('action', row.action)}: ${known('subject', row.subject_type)}`
}
</script>

<template>
  <AdminSearch v-model:term="term" />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="history"
    :title="$t('common.nothing')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :icon="ICONS[row.action] ?? 'history'"
        :title="title(row)"
        :sub="[row.actor ?? $t('admin.system'), row.ip].filter(Boolean).join(' · ')"
        :when="time(row.created_at)"
      >
        <UiButton
          v-if="row.changes && Object.keys(row.changes).length"
          tone="ghost"
          size="sm"
          icon="eye"
          :label="$t('admin.changes')"
          @click="reading = row"
        />
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
  <UiDialog
    v-if="reading"
    :model-value="true"
    :title="title(reading)"
    @update:model-value="reading = null"
  >
    <dl class="flex flex-col gap-2">
      <div
        v-for="(value, key) in reading.changes"
        :key="key"
        class="rounded-2xl bg-page p-3"
        dir="ltr"
      >
        <dt class="text-sm text-mute">
          {{ key }}
        </dt>
        <dd
          class="break-words font-bold"
          dir="auto"
        >
          {{ typeof value === 'object' ? JSON.stringify(value) : value }}
        </dd>
      </div>
    </dl>
  </UiDialog>
</template>
