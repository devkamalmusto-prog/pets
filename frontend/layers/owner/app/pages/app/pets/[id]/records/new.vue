<script setup lang="ts">
import type { RecordKind } from '#layers/core/shared/types/pets'

/** A new record. It can come from a due date or from a visit, with their details already in. */
definePageMeta({ needs: 'account' })
const { params, query } = useRoute()
const id = String(params.id)
const text = (name: string) => typeof query[name] === 'string' ? query[name] : undefined
const doctors = useQuery(() => ownerApi.doctors(id), { client: true })
const visit = useQuery(() => careApi('owner', id).appointment(text('visit')!), { client: true, when: () => !!text('visit') })
const preset = computed(() => visit.data.value
  ? { kind: visit.data.value.kind, title: visit.data.value.title }
  : { kind: text('kind') as RecordKind | undefined, title: text('title'), protocol_id: text('protocol') ?? null })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="records"
    icon="syringe"
    wide
    :title="$t('record.new')"
  >
    <UiAsync
      :loading="doctors.loading.value || visit.loading.value"
      :error="doctors.error.value ?? visit.error.value"
    >
      <RecordForm
        by="owner"
        :pet-id="id"
        :species-id="pet.species.id"
        :preset="preset"
        :appointment-id="text('visit')"
        :doctors="doctors.data.value ?? []"
        @saved="leave(`/app/pets/${id}?tab=records`)"
      />
    </UiAsync>
  </DeskPage>
</template>
