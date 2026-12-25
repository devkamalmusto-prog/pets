<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: row, loading, error, refresh } = useQuery(() => bookingApi.bill(id), { client: true, vital: true })
const print = () => window.print()
usePageSeo(() => ({ title: t('bill.one'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      :title="$t('bill.one')"
      icon="receipt"
      back="/app/bookings?tab=bills"
    >
      <template #actions>
        <BillState :state="row.state" />
        <UiButton
          class="no-print"
          tone="soft"
          icon="printer"
          :label="$t('common.print')"
          @click="print"
        />
      </template>
      <BillPaper :bill="row" />
    </UiSheet>
  </UiAsync>
</template>
