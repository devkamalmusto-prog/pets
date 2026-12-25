<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { desk: id, offer } = useRoute().params as { desk: string, offer: string }
const isNew = offer === 'new'
const leave = useLeave()
const { data: row, loading, error, refresh } = useQuery(() => deskApi.offer(id, offer), { client: true, vital: true, when: () => !isNew })
</script>

<template>
  <ClinicFrame
    task
    :title="$t(isNew ? 'desk.service_new' : 'desk.service_edit')"
    icon="list-checks"
    :back="`/desk/${id}/services`"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <ClinicOfferForm
        v-if="isNew || row"
        :desk="id"
        :offer="row"
        @saved="leave(`/desk/${id}/services`)"
      />
    </UiAsync>
  </ClinicFrame>
</template>
