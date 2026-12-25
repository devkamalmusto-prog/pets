<script setup lang="ts">
import type { AppRelease } from '#layers/admin/shared/types/control'

/** Versions of the phone app. Stopping one closes it on every phone with the next request. */
definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const api = useApi()
const { explain } = useToast()

const tab = useTab(() => ['android', 'ios'] as const)
const tabs = computed(() => (['android', 'ios'] as const).map(key => ({ key, icon: 'smartphone', label: t(`control.release.${key}`) })))
const trashed = ref(false)
const rows = useList(() => controlApi.releases, { client: true, query: () => ({ status: tab.value, trashed: trashed.value ? 1 : null, per_page: 12 }) })
const refresh = () => rows.refresh()

/** Everything the form would send, with one switch turned. */
const turn = (release: AppRelease) => act({
  method: 'put',
  to: controlApi.release(release.id),
  body: { ...release, is_stopped: !release.is_stopped },
  ask: release.is_stopped
    ? { title: t('control.release.open_ask', { version: release.version }), yes: t('control.release.open_yes'), icon: 'circle-check', tone: 'mint' }
    : { title: t('control.release.stop_ask', { version: release.version }), body: t('control.release.stop_body'), yes: t('control.release.stop_yes'), icon: 'octagon-x', tone: 'red' },
}).then(done => done && refresh())
const remove = (release: AppRelease) => act({
  method: 'delete',
  to: controlApi.release(release.id),
  ask: { title: t('control.release.delete_ask', { version: release.version }), body: t('admin.row_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', controlApi.restoreRelease(release.id)).then(refresh, explain),
}).then(done => done && refresh())
const restore = (release: AppRelease) => act({ method: 'post', to: controlApi.restoreRelease(release.id), ask: { title: t('admin.row_restore', { name: release.version }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && refresh())
const purge = (release: AppRelease) => act({ method: 'delete', to: controlApi.purgeRelease(release.id), ask: { title: t('admin.row_purge', { name: release.version }), yes: t('common.purge'), icon: 'triangle-alert', tone: 'red' } }).then(done => done && refresh())
usePageSeo(() => ({ title: t('control.group.releases'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control?part=running"
    icon="smartphone"
    :title="$t('control.group.releases')"
    :sub="$t('control.about.releases')"
  >
    <template #actions>
      <UiButton
        icon="plus"
        :to="`/admin/control/releases/new?platform=${tab}`"
      >
        {{ $t('control.release.new') }}
      </UiButton>
    </template>
    <div class="flex flex-wrap items-center justify-between gap-2">
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('control.group.releases')"
      />
      <UiButton
        :tone="trashed ? 'brand' : 'line'"
        icon="trash-2"
        :aria-pressed="trashed"
        @click="trashed = !trashed"
      >
        {{ $t('common.deleted') }}
      </UiButton>
    </div>
    <UiAsync
      :loading="rows.loading.value"
      :error="rows.error.value"
      :empty="rows.empty.value"
      icon="smartphone"
      :title="$t('control.release.none')"
      :body="$t('control.release.none_body')"
      @retry="rows.refresh"
    >
      <UiRows>
        <UiRow
          v-for="release in rows.items.value"
          :key="release.id"
          icon="smartphone"
          :tone="release.is_stopped ? 'red' : 'brand'"
          :title="release.version"
          :sub="release.notes?.ar"
          :when="date(release.created_at)"
        >
          <template #state>
            <UiTag
              v-if="release.is_stopped"
              tone="red"
              icon="octagon-x"
            >
              {{ $t('control.release.stopped') }}
            </UiTag>
            <UiTag
              v-else
              tone="mint"
              icon="circle-check"
            >
              {{ $t('control.release.works') }}
            </UiTag>
            <UiTag
              v-if="release.is_required"
              tone="amber"
            >
              {{ $t('control.release.required') }}
            </UiTag>
          </template>
          <template v-if="release.deleted_at">
            <UiButton
              tone="soft"
              size="sm"
              icon="undo-2"
              @click="restore(release)"
            >
              {{ $t('common.restore') }}
            </UiButton>
            <UiButton
              tone="ghost"
              size="sm"
              icon="trash-2"
              class="text-red"
              :label="$t('common.purge')"
              @click="purge(release)"
            />
          </template>
          <template v-else>
            <UiButton
              :tone="release.is_stopped ? 'mint' : 'line'"
              size="sm"
              :icon="release.is_stopped ? 'circle-check' : 'octagon-x'"
              @click="turn(release)"
            >
              {{ $t(release.is_stopped ? 'control.release.open' : 'control.release.stop') }}
            </UiButton>
            <UiButton
              tone="ghost"
              size="sm"
              icon="pencil"
              :label="$t('common.edit')"
              :to="`/admin/control/releases/${release.id}`"
            />
            <UiButton
              tone="ghost"
              size="sm"
              icon="trash-2"
              class="text-red"
              :label="$t('common.delete')"
              @click="remove(release)"
            />
          </template>
        </UiRow>
      </UiRows>
      <UiPager :pager="rows.pager" />
    </UiAsync>
  </UiSheet>
</template>
