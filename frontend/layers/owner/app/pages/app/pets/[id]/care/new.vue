<script setup lang="ts">
definePageMeta({ needs: 'account' })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="care"
    icon="hand-heart"
    :title="$t('stay.start')"
  >
    <DeskStayForm
      :pet="pet"
      @saved="leave(`/app/pets/${pet.id}?tab=care`)"
    />
  </DeskPage>
</template>
