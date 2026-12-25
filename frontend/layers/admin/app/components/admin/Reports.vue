<script setup lang="ts">
import type { Report } from '#layers/admin/shared/types/admin'

const { t } = useI18n()
const { ago } = useFormat()
const act = useAct()
const status = ref<string | null>('open')
const list = useList(() => adminApi.reports, { client: true, query: () => ({ status: status.value, per_page: 10 }) })
const STATES = { open: 'clock', removed: 'trash-2', dismissed: 'circle-check' } as const

const KINDS = { post: 'message-circle-heart', comment: 'message-circle', message: 'messages-square', user: 'user' } as const

const decide = (row: Report, decision: 'removed' | 'dismissed') => act({
  method: 'post',
  to: adminApi.report(row.id),
  body: { decision },
  ask: decision === 'removed'
    ? { title: t('admin.remove_ask'), body: row.text ?? undefined, yes: t('admin.remove_yes'), icon: 'trash-2', tone: 'red' }
    : { title: t('admin.dismiss_ask'), yes: t('admin.dismiss_yes'), icon: 'circle-check' },
}).then(done => done && list.refresh())
</script>

<template>
  <UiChoice
    v-model="status"
    small
    :columns="3"
    :choices="choicesOf(STATES, key => $t(`admin.report.${key}`))"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="flag"
    :title="$t('admin.no_reports')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :icon="KINDS[row.type]"
        :title="row.text ?? $t('admin.gone')"
        :sub="[row.reporter.name, row.note].filter(Boolean).join(' · ')"
        :when="ago(row.created_at)"
        tone="red"
      >
        <template #state>
          <UiTag
            tone="amber"
            icon="flag"
          >
            {{ $t(`social.reasons.${row.reason}`) }}
          </UiTag>
        </template>
        <template v-if="row.status === 'open'">
          <UiButton
            tone="red"
            size="sm"
            @click="decide(row, 'removed')"
          >
            {{ $t('admin.remove') }}
          </UiButton>
          <UiButton
            tone="line"
            size="sm"
            @click="decide(row, 'dismissed')"
          >
            {{ $t('admin.dismiss') }}
          </UiButton>
        </template>
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
