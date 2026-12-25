<script setup lang="ts">
import type { DeletedPet } from '#layers/core/shared/types/pets'

definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { join } = useFormat()
const act = useAct()
const { filters, query, active, clear } = useFilters(['q', 'species_id'])
const tab = useTab(() => ['current', 'deleted'] as const)
const tabs = computed(() => [{ key: 'current' as const, label: t('common.current'), icon: 'paw-print' }, { key: 'deleted' as const, label: t('common.deleted'), icon: 'trash-2' }])
const trashed = computed(() => tab.value === 'deleted')
const list = useList(() => ownerApi.pets, { client: true, query: () => ({ ...query(), trashed: trashed.value ? 1 : null, per_page: 12 }) })

const isLinked = (pet: unknown) => Object.keys((pet as DeletedPet).linked ?? {}).length > 0
const why = (pet: unknown) => isLinked(pet)
  ? t('owner.linked', { what: join(Object.keys((pet as DeletedPet).linked).map(name => t(`owner.links.${name}`))) })
  : t('owner.not_linked')

const restore = (pet: { id: string, name: string }) => act({ method: 'post', to: ownerApi.restore(pet.id), ask: { title: t('owner.restore_ask', { name: pet.name }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && list.refresh())
const purge = (pet: { id: string, name: string }) => act({ method: 'delete', to: ownerApi.purge(pet.id), ask: { title: t('owner.purge_ask', { name: pet.name }), body: t('owner.purge_body'), yes: t('common.purge'), icon: 'triangle-alert', tone: 'red' } }).then(done => done && list.refresh())
usePageSeo(() => ({ title: t('nav.my_pets'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.my_pets')"
    icon="paw-print"
  >
    <UiButton
      to="/app/pets/new"
      icon="plus"
    >
      {{ $t('owner.add') }}
    </UiButton>
  </UiPageHead>
  <UiTabs
    v-model="tab"
    :tabs="tabs"
    :label="$t('nav.my_pets')"
  />
  <UiFilters
    :filters="filters"
    :active="active"
    :placeholder="$t('owner.search')"
    @clear="clear"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    :icon="trashed ? 'trash-2' : 'paw-print'"
    :title="$t(trashed ? 'owner.none_deleted' : 'pet.none')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <PetTile
        v-for="pet in list.items.value"
        :key="pet.id"
        :pet="pet"
        :to="trashed ? undefined : `/app/pets/${pet.id}`"
      >
        <div
          v-if="trashed"
          class="flex w-full flex-col gap-2"
        >
          <p class="text-sm text-mute">
            {{ why(pet) }}
          </p>
          <div class="flex gap-2">
            <UiButton
              tone="soft"
              size="sm"
              icon="undo-2"
              class="flex-1"
              @click="restore(pet)"
            >
              {{ $t('common.restore') }}
            </UiButton>
            <UiButton
              v-if="!isLinked(pet)"
              tone="line"
              size="sm"
              icon="trash-2"
              class="text-red"
              :label="$t('common.purge')"
              @click="purge(pet)"
            />
          </div>
        </div>
        <UiButton
          v-else
          :to="`/app/pets/${pet.id}`"
          tone="soft"
          size="sm"
          icon="paw-print"
          class="flex-1"
        >
          {{ $t('common.open') }}
        </UiButton>
      </PetTile>
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
