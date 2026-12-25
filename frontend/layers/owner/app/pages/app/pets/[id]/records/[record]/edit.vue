<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const back = `/app/pets/${id}/records/${String(params.record)}`
const { data: record, loading, error, refresh } = useQuery(() => careApi('owner', id).record(String(params.record)), { client: true, vital: true })
const doctors = useQuery(() => ownerApi.doctors(id), { client: true })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    icon="pencil"
    wide
    :back="back"
    :title="$t('record.edit')"
  >
    <UiAsync
      :loading="loading || doctors.loading.value"
      :error="error"
      @retry="refresh"
    >
      <RecordForm
        by="owner"
        :pet-id="id"
        :species-id="pet.species.id"
        :record="record"
        :doctors="doctors.data.value ?? []"
        @saved="leave(back)"
      />
    </UiAsync>
  </DeskPage>
</template>
