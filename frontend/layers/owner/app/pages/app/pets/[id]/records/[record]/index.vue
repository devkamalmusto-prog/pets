<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const { data: record, loading, error, refresh } = useQuery(() => careApi('owner', id).record(String(params.record)), { client: true, vital: true })
</script>

<template>
  <DeskPage
    tab="records"
    wide
    :icon="record?.icon ?? 'syringe'"
    :title="record?.title ?? $t('owner.tabs.records')"
  >
    <template #actions>
      <UiButton
        v-if="record && !record.sealed && !record.deleted_at"
        icon="pencil"
        :to="`/app/pets/${id}/records/${record.id}/edit`"
      >
        {{ $t('common.edit') }}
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
  </DeskPage>
</template>
