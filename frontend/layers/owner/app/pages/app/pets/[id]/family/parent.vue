<script setup lang="ts">
definePageMeta({ needs: 'account' })
const role = useRoute().query.role === 'dam' ? 'dam' : 'sire'
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="family"
    icon="link"
    :title="$t('family.link_title', { role: $t(`family.role.${role[0]}`) })"
  >
    <DeskParentForm
      :pet="pet"
      :role="role"
      @saved="leave(`/app/pets/${pet.id}?tab=family`)"
    />
  </DeskPage>
</template>
