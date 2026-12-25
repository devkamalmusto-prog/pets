<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const leave = useLeave()
</script>

<template>
  <VetPage
    v-slot="{ pet }"
    icon="cake"
    :title="$t('vet.confirm_age')"
  >
    <VetAgeForm
      :pet="pet"
      @saved="leave(`/vet/pets/${pet.id}`)"
    />
  </VetPage>
</template>
