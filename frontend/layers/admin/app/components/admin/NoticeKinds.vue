<script setup lang="ts">
import type { NotificationKind } from '#layers/admin/shared/types/messaging'

/** Every automatic notification, and whether it also goes out as a push message or an email. */
const { t } = useI18n()
const act = useAct()
const { data, loading, error, refresh } = useQuery(() => adminApi.kinds, { client: true })

const sources = computed(() => Object.keys(NOTICE_SOURCES).filter(source => data.value?.some(kind => kind.module === source)))
const source = useTab(() => Object.keys(NOTICE_SOURCES), 'of')
const tabs = computed(() => sources.value.map(key => ({ key, icon: NOTICE_SOURCES[key]!, label: t(`messaging.source.${key}`) })))
const kinds = computed(() => data.value?.filter(kind => kind.module === source.value) ?? [])
const WAYS = [['push', 'bell-ring'], ['mail', 'mail']] as const

/** The place of a name in the sentence, such as «:pet», reads as three dots. */
const sample = (text: string) => text.replace(/:[a-z_]+/g, '…')
async function toggle(kind: NotificationKind, way: 'push' | 'mail') {
  const body = { key: kind.key, push: kind.push, mail: kind.mail, [way]: !kind[way] }
  const done = await act({ method: 'put', to: adminApi.kind, body, ask: { title: t(kind[way] ? `messaging.${way}_stop` : `messaging.${way}_start`), body: sample(kind.text), yes: t('common.yes_save'), icon: kind[way] ? 'bell-off' : 'bell-ring' } })
  if (done) await refresh()
}
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiTabs
      v-model="source"
      :tabs="tabs"
      :label="$t('messaging.tab.kinds')"
    />
    <UiRows>
      <UiRow
        v-for="kind in kinds"
        :key="kind.key"
        :icon="NOTICE_SOURCES[kind.module]"
        :title="sample(kind.text)"
      >
        <UiButton
          v-for="[way, icon] in WAYS"
          :key="way"
          size="sm"
          :tone="kind[way] ? 'mint' : 'line'"
          :icon="kind[way] ? 'check' : icon"
          :aria-pressed="kind[way]"
          @click="toggle(kind, way)"
        >
          {{ $t(`messaging.way.${way}`) }}
        </UiButton>
      </UiRow>
    </UiRows>
  </UiAsync>
</template>
