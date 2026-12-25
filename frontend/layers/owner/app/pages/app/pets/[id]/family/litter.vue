<script setup lang="ts">
definePageMeta({ needs: 'account' })
const from = String(useRoute().query.mating ?? '')
const leave = useLeave()
const mating = useQuery(() => ownerApi.mating(from), { client: true, when: () => !!from })
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="family"
    icon="baby"
    wide
    :title="$t('family.birth')"
    :sub="$t('family.litters_body')"
  >
    <UiAsync
      :loading="mating.loading.value"
      :error="mating.error.value"
      @retry="mating.refresh"
    >
      <DeskLitterForm
        :pet="pet"
        :mating="mating.data.value"
        @saved="leave(`/app/pets/${pet.id}?tab=family`)"
      />
    </UiAsync>
  </DeskPage>
</template>
