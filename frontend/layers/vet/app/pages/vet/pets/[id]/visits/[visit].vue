<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.visit === 'new'
const visit = useQuery(() => careApi('vet', id).appointment(String(params.visit)), { client: true, vital: true, when: () => !isNew })
const leave = useLeave()
</script>

<template>
  <VetPage
    tab="visits"
    icon="calendar-plus"
    :title="$t(isNew ? 'visit.next' : 'visit.edit')"
  >
    <UiAsync
      :loading="visit.loading.value"
      :error="visit.error.value"
      @retry="visit.refresh"
    >
      <CareVisitForm
        by="vet"
        :pet-id="id"
        :appointment="visit.data.value"
        @saved="leave(`/vet/pets/${id}?tab=visits`)"
      />
    </UiAsync>
  </VetPage>
</template>
