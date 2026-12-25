<script setup lang="ts">
import type { AuditEntry } from '#layers/admin/shared/types/admin'

const { t, te } = useI18n()
const { time } = useFormat()
const term = ref('')
const list = useList(() => adminApi.audit, { client: true, query: () => ({ q: term.value, per_page: 12 }) })
const ICONS: Record<string, string> = { created: 'plus', updated: 'pencil', deleted: 'trash-2', restored: 'undo-2', purged: 'triangle-alert' }
/** The entry whose changes are open, under its own line. */
const reading = ref<string | null>(null)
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
      <template
        v-for="row in list.items.value"
        :key="row.id"
      >
        <UiRow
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
            @click="reading = reading === row.id ? null : row.id"
          />
        </UiRow>
        <li
          v-if="reading === row.id"
          class="grid gap-2 pb-3 sm:grid-cols-2 lg:grid-cols-3"
        >
          <p
            v-for="(value, key) in row.changes"
            :key="key"
            class="rounded-2xl bg-page p-3"
            dir="ltr"
          >
            <span class="block text-sm text-mute">{{ key }}</span>
            <b
              class="break-words"
              dir="auto"
            >{{ typeof value === 'object' ? JSON.stringify(value) : value }}</b>
          </p>
        </li>
      </template>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
