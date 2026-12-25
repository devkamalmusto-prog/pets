<script setup lang="ts">
/** The vet writes and seals. It can finish a visit, or correct an earlier sealed record. */
definePageMeta({ needs: 'medical.sign' })
const { params, query } = useRoute()
const id = String(params.id)
const api = careApi('vet', id)
const text = (name: string) => typeof query[name] === 'string' ? query[name] : undefined
const visit = useQuery(() => api.appointment(text('visit')!), { client: true, when: () => !!text('visit') })
const amends = useQuery(() => api.record(text('amends')!), { client: true, when: () => !!text('amends') })
const leave = useLeave()
</script>

<template>
  <VetPage
    v-slot="{ pet }"
    tab="records"
    icon="shield-check"
    wide
    :title="$t(text('amends') ? 'record.amend' : 'vet.seal_new')"
  >
    <UiAsync
      :loading="visit.loading.value || amends.loading.value"
      :error="visit.error.value ?? amends.error.value"
    >
      <RecordForm
        by="vet"
        :pet-id="id"
        :species-id="pet.species.id"
        :amends="amends.data.value"
        :appointment-id="text('visit')"
        :preset="visit.data.value ? { kind: visit.data.value.kind, title: visit.data.value.title } : undefined"
        @saved="leave(`/vet/pets/${id}?tab=records`)"
      />
    </UiAsync>
  </VetPage>
</template>
