<script setup lang="ts">
import type { ManagedVet } from '#layers/core/shared/types/directory'

/** Applying for the vet role, and the vet's public profile after approval. */
const { data, loading, error, refresh } = useQuery(() => accountApi.vet, { client: true })
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <AccountVetForm
      :key="data?.id"
      :profile="(data as ManagedVet | null)"
      @saved="refresh"
    />
  </UiAsync>
</template>
