<script setup lang="ts">
import type { ReferenceRow } from '#layers/admin/shared/types/admin'

/** Every managed list of the platform on one screen. What each holds comes from the API. */
definePageMeta({ needs: 'admin.view' })
const { t } = useI18n()
const act = useAct()
const api = useApi()
const { explain } = useToast()
const schema = useQuery(() => adminApi.lists, { client: true })
const ICONS: Record<string, string> = { countries: 'globe', governorates: 'map', cities: 'map-pin', roles: 'key-round', species: 'paw-print', breeds: 'dna', specialties: 'stethoscope', services: 'list-checks', protocols: 'syringe', pages: 'file-text', faqs: 'circle-help', site_texts: 'pencil' }

const name = useTab(() => (schema.data.value ?? []).map(list => list.key), 'list')
const tabs = computed(() => (schema.data.value ?? []).map(list => ({ key: list.key, label: t(`admin.list.${list.key}`), icon: ICONS[list.key] ?? 'list-checks' })))
const current = computed(() => schema.data.value?.find(list => list.key === name.value))

const term = ref('')
const trashed = ref(false)
watch(name, () => {
  term.value = ''
  trashed.value = false
})
const rows = useList(() => adminApi.rows(name.value ?? 'species'), { client: true, when: () => !!current.value, query: () => ({ q: term.value, trashed: trashed.value ? 1 : null, per_page: 12 }) })

const editing = shallowRef<{ row: ReferenceRow | null } | null>(null)
const refresh = () => rows.refresh()
const remove = (row: ReferenceRow) => act({
  method: 'delete',
  to: adminApi.row(name.value, row.id),
  ask: { title: t('admin.row_delete', { name: row.label }), body: t('admin.row_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', adminApi.restoreRow(name.value, row.id)).then(refresh, explain),
}).then(done => done && refresh())
const restore = (row: ReferenceRow) => act({ method: 'post', to: adminApi.restoreRow(name.value, row.id), ask: { title: t('admin.row_restore', { name: row.label }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && refresh())
const purge = (row: ReferenceRow) => act({ method: 'delete', to: adminApi.purgeRow(name.value, row.id), ask: { title: t('admin.row_purge', { name: row.label }), body: t('admin.row_purge_body'), yes: t('common.purge'), icon: 'triangle-alert', tone: 'red' } }).then(done => done && refresh())
usePageSeo(() => ({ title: t('nav.lists'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.lists')"
    icon="list-checks"
  />
  <UiAsync
    :loading="schema.loading.value"
    :error="schema.error.value"
    @retry="schema.refresh"
  >
    <UiPanel v-if="current">
      <UiTabs
        v-model="name"
        :tabs="tabs"
        :label="$t('nav.lists')"
      />
      <AdminSearch
        :key="name"
        v-model:term="term"
        v-model:trashed="trashed"
        bin
      >
        <UiButton
          icon="plus"
          @click="editing = { row: null }"
        >
          {{ $t('common.add') }}
        </UiButton>
      </AdminSearch>
      <UiAsync
        :loading="rows.loading.value"
        :error="rows.error.value"
        :empty="rows.empty.value"
        :icon="ICONS[name] ?? 'list-checks'"
        :title="$t('common.nothing')"
        @retry="rows.refresh"
      >
        <UiRows>
          <UiRow
            v-for="row in rows.items.value"
            :key="row.id"
            :icon="typeof row.icon === 'string' ? row.icon : ICONS[name]"
            :title="name === 'site_texts' ? $t(`admin.key.${row.key}`) : row.label"
            :sub="(row.name as { en?: string } | undefined)?.en"
          >
            <template v-if="row.deleted_at">
              <UiButton
                tone="soft"
                size="sm"
                icon="undo-2"
                @click="restore(row)"
              >
                {{ $t('common.restore') }}
              </UiButton>
              <UiButton
                tone="ghost"
                size="sm"
                icon="trash-2"
                class="text-red"
                :label="$t('common.purge')"
                @click="purge(row)"
              />
            </template>
            <template v-else>
              <UiButton
                tone="ghost"
                size="sm"
                icon="pencil"
                :label="$t('common.edit')"
                @click="editing = { row }"
              />
              <UiButton
                tone="ghost"
                size="sm"
                icon="trash-2"
                class="text-red"
                :label="$t('common.delete')"
                @click="remove(row)"
              />
            </template>
          </UiRow>
        </UiRows>
        <UiPager :pager="rows.pager" />
      </UiAsync>
      <AdminRowForm
        v-if="editing"
        :model-value="true"
        :list="current"
        :row="editing.row"
        @update:model-value="editing = null"
        @saved="refresh"
      />
    </UiPanel>
  </UiAsync>
</template>
