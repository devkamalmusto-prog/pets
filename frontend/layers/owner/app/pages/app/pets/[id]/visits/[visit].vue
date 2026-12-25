<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.visit === 'new'
const visit = useQuery(() => careApi('owner', id).appointment(String(params.visit)), { client: true, vital: true, when: () => !isNew })
const doctors = useQuery(() => ownerApi.doctors(id), { client: true })
const leave = useLeave()
</script>

<template>
  <DeskPage
    tab="next"
    icon="calendar-plus"
    :title="$t(isNew ? 'visit.new' : 'visit.edit')"
  >
    <UiAsync
      :loading="visit.loading.value || doctors.loading.value"
      :error="visit.error.value"
      @retry="visit.refresh"
    >
      <CareVisitForm
        by="owner"
        :pet-id="id"
        :appointment="visit.data.value"
        :doctors="doctors.data.value ?? []"
        @saved="leave(`/app/pets/${id}`)"
      />
    </UiAsync>
  </DeskPage>
</template>
