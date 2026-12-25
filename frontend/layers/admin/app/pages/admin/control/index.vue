<script setup lang="ts">
/** The control center: how the platform looks, what it says, how it runs and its limits. */
definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const { can } = useSession()
const { data, loading, error, refresh } = useQuery(() => controlApi.groups, { client: true })
const service = useSetup().of('service')

const named = [...CONTROL_PARTS.face, ...CONTROL_PARTS.running, 'caches']
const groupTile = (key: string) => {
  const group = data.value?.find(one => one.key === key)
  return group ? [{ key, to: `/admin/control/${key}`, icon: group.icon, changed: group.changed.length, alert: key === 'service' && service.value.closed }] : []
}
const page = (key: string, to: string, icon: string) => ({ key, to, icon, changed: 0, alert: false })
const parts = computed(() => ({
  face: [...CONTROL_PARTS.face.flatMap(groupTile)],
  words: [page('words', '/admin/control/words', 'type'), ...(can('content.manage') ? [page('texts', '/admin/lists?list=site_texts', 'pencil'), page('blocks', '/admin/lists?list=site_blocks', 'rows-3'), page('pages', '/admin/lists?list=pages', 'file-text')] : []), ...(can('reference.manage') || can('content.manage') || can('roles.manage') ? [page('lists', '/admin/lists', 'list-checks')] : [])],
  running: [page('releases', '/admin/control/releases', 'smartphone'), page('caches', '/admin/control/caches', 'zap'), ...CONTROL_PARTS.running.flatMap(groupTile), ...(can('messaging.manage') ? [page('messaging', '/admin/messaging', 'bell')] : [])],
  limits: (data.value ?? []).filter(group => !named.includes(group.key)).flatMap(group => groupTile(group.key)),
}))
const PARTS = { face: 'palette', words: 'type', running: 'gauge', limits: 'shield-check' } as const
const tab = useTab(() => Object.keys(PARTS) as (keyof typeof PARTS)[], 'part')
const tabs = computed(() => Object.entries(PARTS).map(([key, icon]) => ({ key: key as keyof typeof PARTS, icon, label: t(`control.part.${key}`) })))
usePageSeo(() => ({ title: t('nav.control'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.control')"
    :sub="$t('control.sub')"
    icon="sliders-horizontal"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.control')"
    />
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <div class="grid gap-2.5 md:grid-cols-2 md:gap-4">
        <AdminControlTile
          v-for="tile in parts[tab]"
          :key="tile.key"
          v-bind="{ to: tile.to, icon: tile.icon, changed: tile.changed, alert: tile.alert }"
          :title="$t(`control.group.${tile.key}`)"
          :sub="$t(`control.about.${tile.key}`)"
        />
      </div>
    </UiAsync>
  </UiPanel>
</template>
