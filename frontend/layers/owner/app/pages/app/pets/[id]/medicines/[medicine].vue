<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.medicine === 'new'
const medicine = useQuery(() => careApi('owner', id).medicine(String(params.medicine)), { client: true, vital: true, when: () => !isNew })
const leave = useLeave()
</script>

<template>
  <DeskPage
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
        by="owner"
        :pet-id="id"
        :medicine="medicine.data.value"
        @saved="leave(`/app/pets/${id}?tab=medicines`)"
      />
    </UiAsync>
  </DeskPage>
</template>
