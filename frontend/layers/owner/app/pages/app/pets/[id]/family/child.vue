<script setup lang="ts">
definePageMeta({ needs: 'account' })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="family"
    icon="baby"
    :title="$t('family.child_title')"
    :sub="$t('family.child_sub')"
  >
    <DeskChildForm
      :pet="pet"
      @saved="leave(`/app/pets/${pet.id}?tab=family`)"
    />
    <UiButton
      tone="line"
      icon="pencil"
      :to="`/app/pets/${pet.id}/family/relatives/new?kind=child`"
    >
      {{ $t('family.child_written') }}
    </UiButton>
  </DeskPage>
</template>
