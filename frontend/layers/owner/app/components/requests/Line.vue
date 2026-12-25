<script setup lang="ts">
import type { PetSummary, RequestStatus } from '#layers/core/shared/types/pets'

/** One request about a pet, whatever it asks for. The buttons come from outside. */
defineProps<{ request: { pet: PetSummary, status: RequestStatus, incoming: boolean, created_at: string }, title: string, sub?: string | null }>()
const { ago } = useFormat()
</script>

<template>
  <UiRow
    :title="title"
    :sub="sub"
    :when="ago(request.created_at)"
  >
    <template #lead>
      <UiAvatar
        :media="request.pet.photo"
        :icon="request.pet.species.icon"
        :size="56"
      />
    </template>
    <template #state>
      <UiTag
        :tone="REQUEST_STATUS[request.status].tone"
        :icon="REQUEST_STATUS[request.status].icon"
      >
        {{ $t(`requests.status.${request.status}`) }}
      </UiTag>
      <UiTag :icon="request.incoming ? 'inbox' : 'send'">
        {{ $t(request.incoming ? 'requests.incoming' : 'requests.outgoing') }}
      </UiTag>
    </template>
    <slot v-if="request.status === 'pending'" />
    <slot name="always" />
  </UiRow>
</template>
