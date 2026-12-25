<script setup lang="ts">
import type { ManagedPet } from '#layers/admin/shared/types/admin'

/** Every pet of the platform. A deleted one comes back from the same list. */
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const api = useApi()
const { explain } = useToast()
const term = ref('')
const status = ref<string | null>(null)
const trashed = ref(false)
const list = useList(() => adminApi.pets, { client: true, query: () => ({ q: term.value, status: status.value, trashed: trashed.value ? 1 : null, per_page: 12 }) })

const refresh = () => list.refresh()
const restore = (pet: ManagedPet) => act({ method: 'post', to: adminApi.restorePet(pet.id), ask: { title: t('admin.pet_restore', { name: pet.name }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && refresh())
const remove = (pet: ManagedPet) => act({
  method: 'delete',
  to: adminApi.pet(pet.id),
  ask: { title: t('admin.pet_delete', { name: pet.name }), body: t('admin.pet_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', adminApi.restorePet(pet.id)).then(refresh, explain),
}).then(done => done && refresh())
</script>

<template>
  <AdminSearch
    v-model:term="term"
    v-model:status="status"
    v-model:trashed="trashed"
    bin
    :choices="choicesOf(PET_STATUS, key => $t(`pet.status.${key}`))"
    :label="$t('admin.status')"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="paw-print"
    :title="$t('common.nothing')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="pet in list.items.value"
        :key="pet.id"
        :title="pet.name"
        :sub="[pet.breed ?? pet.species.name, pet.owner.name].join(' · ')"
        :when="date(pet.created_at, 'medium')"
        :to="pet.deleted_at || !pet.is_public ? undefined : `/pets/${pet.slug}`"
      >
        <template #lead>
          <UiAvatar
            :media="pet.photo"
            :icon="pet.species.icon"
            :size="52"
          />
        </template>
        <template #state>
          <PetStatus :status="pet.status" />
          <UiTag
            v-if="!pet.is_public"
            icon="eye-off"
          >
            {{ $t('admin.pet_hidden') }}
          </UiTag>
        </template>
        <UiButton
          v-if="pet.deleted_at"
          tone="soft"
          size="sm"
          icon="undo-2"
          @click="restore(pet)"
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
          @click="remove(pet)"
        />
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
