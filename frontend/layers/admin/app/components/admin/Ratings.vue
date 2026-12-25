<script setup lang="ts">
import type { Rating } from '#layers/core/shared/types/ratings'

/** What people wrote about doctors, places and hosts. The team takes down only what breaks the rules. */
const { t } = useI18n()
const { ago } = useFormat()
const act = useAct()
const api = useApi()
const { explain } = useToast()
const term = ref('')
const status = ref<string | null>(null)
const trashed = ref(false)
const list = useList(() => adminApi.ratings, { client: true, query: () => ({ q: term.value, status: status.value, trashed: trashed.value ? 1 : null, per_page: 10 }) })
const KINDS = { vet: 'stethoscope', organization: 'building-2', host: 'house-heart' } as const

const refresh = () => list.refresh()
const restore = (row: Rating) => act({ method: 'post', to: adminApi.restoreRating(row.id), ask: { title: t('admin.rating_restore'), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && refresh())
const remove = (row: Rating) => act({
  method: 'delete',
  to: adminApi.rating(row.id),
  ask: { title: t('admin.rating_delete', { name: row.author.name }), body: row.words ?? undefined, yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', adminApi.restoreRating(row.id)).then(refresh, explain),
}).then(done => done && refresh())
</script>

<template>
  <AdminSearch
    v-model:term="term"
    v-model:status="status"
    v-model:trashed="trashed"
    bin
    :choices="[{ value: 'low', label: $t('admin.rating_low'), icon: 'trending-down' }]"
    :label="$t('admin.status')"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="star"
    :title="$t('rating.none')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :icon="KINDS[row.subject.type]"
        :title="row.author.name"
        :sub="row.words ?? undefined"
        :when="ago(row.created_at)"
      >
        <template #state>
          <RatingRow :stars="row.stars" />
        </template>
        <UiButton
          v-if="row.deleted_at"
          tone="soft"
          size="sm"
          icon="undo-2"
          @click="restore(row)"
        >
          {{ $t('common.restore') }}
        </UiButton>
        <UiButton
          v-else
          tone="ghost"
          size="sm"
          icon="trash-2"
          class="text-red"
          :label="$t('common.delete')"
          @click="remove(row)"
        />
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
