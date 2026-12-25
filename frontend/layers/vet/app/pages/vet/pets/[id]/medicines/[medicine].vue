<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.medicine === 'new'
const medicine = useQuery(() => careApi('vet', id).medicine(String(params.medicine)), { client: true, vital: true, when: () => !isNew })
const leave = useLeave()
</script>

<template>
  <VetPage
    tab="medicines"
    icon="pill"
    :title="$t(isNew ? 'medicine.new' : 'medicine.edit')"
  >
    <UiAsync
      :loading="medicine.loading.value"
      :error="medicine.error.value"
      @retry="medicine.refresh"
    >
      <CareMedicineForm
        by="vet"
        :pet-id="id"
        :medicine="medicine.data.value"
        @saved="leave(`/vet/pets/${id}?tab=medicines`)"
      />
    </UiAsync>
  </VetPage>
</template>
