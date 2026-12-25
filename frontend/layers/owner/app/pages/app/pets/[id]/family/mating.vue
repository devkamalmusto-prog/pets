<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().query.id ?? '')
const leave = useLeave()
const mating = useQuery(() => ownerApi.mating(id), { client: true, when: () => !!id })
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="family"
    icon="heart"
    wide
    :title="$t(id ? 'family.mating_edit_title' : 'family.mating')"
    :sub="$t('family.mating_sub')"
  >
    <UiAsync
      :loading="mating.loading.value"
      :error="mating.error.value"
      @retry="mating.refresh"
    >
      <FamilyMatingForm
        :pet="pet"
        :mating="mating.data.value"
        @saved="leave(`/app/pets/${pet.id}?tab=family`)"
      />
    </UiAsync>
  </DeskPage>
</template>
