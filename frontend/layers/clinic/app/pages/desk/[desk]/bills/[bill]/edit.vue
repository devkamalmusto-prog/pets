<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { desk: id, bill } = useRoute().params as { desk: string, bill: string }
const leave = useLeave()
const { data: row, loading, error, refresh } = useQuery(() => deskApi.bill(id, bill), { client: true, vital: true })
</script>

<template>
  <ClinicFrame
    task
    wide
    :title="$t('bill.change')"
    icon="receipt"
    :back="`/desk/${id}/bills/${bill}`"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <BillForm
        v-if="row"
        :desk="id"
        :bill="row"
        @saved="leave(`/desk/${id}/bills/${bill}`)"
      />
    </UiAsync>
  </ClinicFrame>
</template>
