<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const { params } = useRoute()
const id = String(params.id)
const { data: record, loading, error, refresh } = useQuery(() => careApi('vet', id).record(String(params.record)), { client: true, vital: true })
</script>

<template>
  <VetPage
    tab="records"
    wide
    :icon="record?.icon ?? 'syringe'"
    :title="record?.title ?? $t('vet.records')"
  >
    <template #actions>
      <UiButton
        v-if="record?.sealed"
        tone="soft"
        icon="pencil"
        :to="`/vet/pets/${id}/records/new?amends=${record.id}`"
      >
        {{ $t('record.amend') }}
      </UiButton>
    </template>
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <RecordView
        v-if="record"
        :record="record"
      />
    </UiAsync>
  </VetPage>
</template>
