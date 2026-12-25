<script setup lang="ts">
definePageMeta({ needs: 'account' })
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    icon="key-round"
    wide
    :title="$t('owner.pin.title')"
    :sub="$t('owner.pin.body')"
  >
    <DeskPin :pet="pet" />
  </DeskPage>
</template>
