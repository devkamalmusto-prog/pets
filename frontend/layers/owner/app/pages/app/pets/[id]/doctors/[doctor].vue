<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.doctor === 'new'
const list = useQuery(() => ownerApi.doctors(id), { client: true, when: () => !isNew })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="doctors"
    icon="stethoscope"
    :title="$t(isNew ? 'doctors.add' : 'doctors.edit')"
  >
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      @retry="list.refresh"
    >
      <DeskDoctorForm
        :pet-id="pet.id"
        :doctor="list.data.value?.find(one => one.id === params.doctor) ?? null"
        @saved="leave(`/app/pets/${id}?tab=doctors`)"
      />
    </UiAsync>
  </DeskPage>
</template>
