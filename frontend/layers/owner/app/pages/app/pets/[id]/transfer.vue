<script setup lang="ts">
definePageMeta({ needs: 'account' })
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="card"
    icon="arrow-left-right"
    :title="$t('owner.transfer.title')"
  >
    <DeskTransferForm :pet="pet" />
  </DeskPage>
</template>
