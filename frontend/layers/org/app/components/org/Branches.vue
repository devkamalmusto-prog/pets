<script setup lang="ts">
import type { Branch, ManagedOrganization } from '#layers/core/shared/types/directory'

const props = defineProps<{ organization: ManagedOrganization }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { area } = useFormat()
const act = useAct()

const remove = (branch: Branch) => act({ method: 'delete', to: orgApi.branch(props.organization.id, branch.id), ask: { title: t('org.branch_delete'), body: branch.name ?? area(branch.address), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } }).then(done => done && emit('changed'))
</script>

<template>
  <div class="flex justify-end">
    <UiButton
      icon="plus"
      :to="`/org/${organization.id}/branches/new`"
    >
      {{ $t('org.branch_add') }}
    </UiButton>
  </div>
  <UiRows>
    <UiRow
      v-for="branch in organization.branches"
      :key="branch.id"
      icon="map-pin"
      :title="branch.name ?? area(branch.address)"
      :sub="[area(branch.address), branch.address.address].filter(Boolean).join(' - ')"
      :when="branch.phone && leftToRight(branch.phone)"
    >
      <template #state>
        <UiTag
          v-if="branch.is_main"
          tone="mint"
          icon="star"
        >
          {{ $t('org.branch_main') }}
        </UiTag>
        <UiTag
          v-if="!branch.address.location"
          tone="amber"
          icon="map-pin"
        >
          {{ $t('org.branch_no_pin') }}
        </UiTag>
      </template>
      <UiButton
        tone="ghost"
        size="sm"
        icon="pencil"
        :label="$t('common.edit')"
        :to="`/org/${organization.id}/branches/${branch.id}`"
      />
      <UiButton
        v-if="!branch.is_main"
        tone="ghost"
        size="sm"
        icon="trash-2"
        class="text-red"
        :label="$t('common.delete')"
        @click="remove(branch)"
      />
    </UiRow>
  </UiRows>
</template>
