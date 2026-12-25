<script setup lang="ts">
import type { Broadcast } from '#layers/admin/shared/types/messaging'

/** Messages the team wrote to many people. */
const { t, locale } = useI18n()
const { ago, number } = useFormat()
const list = useList(() => adminApi.broadcasts, { client: true, query: () => ({ per_page: 12 }) })

const audience = (row: Broadcast) => [row.role ?? t('messaging.everyone'), row.governorate, row.author].filter(Boolean).join(' · ')
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="megaphone"
    :title="$t('messaging.no_broadcasts')"
    :body="$t('messaging.no_broadcasts_body')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        icon="megaphone"
        :title="row.text[locale] ?? row.text.ar ?? ''"
        :sub="audience(row)"
        :when="ago(row.created_at)"
        :to="row.link"
      >
        <template #state>
          <UiTag
            :tone="row.finished ? 'mint' : 'amber'"
            :icon="row.finished ? 'check' : 'clock'"
          >
            {{ $t(row.finished ? 'messaging.reached' : 'messaging.reaching', { n: number(row.people_count) }) }}
          </UiTag>
          <UiTag
            v-if="row.push"
            icon="bell-ring"
          >
            {{ number(row.pushed_count) }}
          </UiTag>
          <UiTag
            v-if="row.mail"
            icon="mail"
          >
            {{ $t('messaging.way.mail') }}
          </UiTag>
        </template>
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
