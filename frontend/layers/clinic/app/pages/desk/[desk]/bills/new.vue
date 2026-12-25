<script setup lang="ts">
definePageMeta({ needs: 'account' })
const route = useRoute()
const id = String(route.params.desk)
const from = String(route.query.booking ?? '')
const leave = useLeave()
const booking = useQuery(() => deskApi.booking(id, from), { client: true, when: () => !!from })
</script>

<template>
  <ClinicFrame
    task
    wide
    :title="$t('bill.new')"
    icon="receipt"
    :back="from ? `/desk/${id}/bookings/${from}` : `/desk/${id}/bills`"
  >
    <UiAsync
      :loading="booking.loading.value"
      :error="booking.error.value"
      @retry="booking.refresh"
    >
      <BillForm
        :desk="id"
        :booking="booking.data.value"
        @saved="leave(`/desk/${id}/bills/${$event.id}`)"
      />
    </UiAsync>
  </ClinicFrame>
</template>
