<script setup lang="ts">
import type { Offer } from '#layers/core/shared/types/clinic'

definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
const { t } = useI18n()
const { syp } = useFormat()
const act = useAct()
const api = useApi()
const trashed = ref(false)
const list = useQuery(() => deskApi.offers(id), { client: true, query: () => ({ trashed: trashed.value, per_page: 50 }) })
const restore = (row: Offer) => act({ method: 'post', to: deskApi.restoreOffer(id, row.id), ask: { title: t('desk.service_restore', { name: row.name }), yes: t('common.yes_restore'), icon: 'archive-restore', tone: 'mint' } }).then(done => done && list.refresh())
const remove = (row: Offer) => act({
  method: 'delete',
  to: deskApi.offer(id, row.id),
  ask: { title: t('desk.service_delete', { name: row.name }), body: t('desk.service_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', deskApi.restoreOffer(id, row.id)).then(list.refresh),
}).then(done => done && list.refresh())
</script>

<template>
  <ClinicFrame
    :title="$t('nav.services')"
    icon="list-checks"
  >
    <template #actions>
      <UiButton
        :tone="trashed ? 'mint' : 'soft'"
        icon="trash-2"
        :aria-pressed="trashed"
        :label="$t('common.deleted')"
        @click="trashed = !trashed"
      />
      <UiButton
        :to="`/desk/${id}/services/new`"
        icon="plus"
      >
        {{ $t('desk.service_new') }}
      </UiButton>
    </template>
    <UiPanel>
      <UiAsync
        :loading="list.loading.value"
        :error="list.error.value"
        :empty="list.data.value?.length === 0"
        icon="list-checks"
        :title="$t(trashed ? 'common.nothing' : 'desk.no_services')"
        :body="trashed ? undefined : $t('desk.no_services_body')"
        @retry="list.refresh"
      >
        <UiRows>
          <UiRow
            v-for="row in list.data.value"
            :key="row.id"
            :icon="row.icon"
            :title="row.name"
            :sub="$t('booking.minutes', { n: row.minutes }, row.minutes)"
            :when="row.price_syp === null ? $t('desk.no_price') : syp(row.price_syp)"
            :to="trashed ? undefined : `/desk/${id}/services/${row.id}`"
          >
            <template #state>
              <UiTag
                :tone="row.is_active ? 'mint' : 'soft'"
                :icon="row.is_active ? 'eye' : 'eye-off'"
              >
                {{ $t(row.is_active ? 'desk.service_on' : 'desk.service_off') }}
              </UiTag>
            </template>
            <UiButton
              v-if="trashed"
              tone="mint"
              size="sm"
              icon="archive-restore"
              @click="restore(row)"
            >
              {{ $t('common.restore') }}
            </UiButton>
            <template v-else>
              <UiButton
                tone="soft"
                size="sm"
                icon="pencil"
                :label="$t('common.edit')"
                :to="`/desk/${id}/services/${row.id}`"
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
      </UiAsync>
    </UiPanel>
  </ClinicFrame>
</template>
