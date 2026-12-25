<script setup lang="ts">
definePageMeta({ needs: 'account' })
const leave = useLeave()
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
    <DeskLitterForm
      :pet="pet"
      @saved="leave(`/app/pets/${pet.id}?tab=family`)"
    />
  </DeskPage>
</template>
