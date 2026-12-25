<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const route = useRoute()
usePageSeo(() => ({ title: t('owner.add'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('owner.add')"
    :sub="$t('owner.add_sub')"
    icon="paw-print"
  />
  <PetForm :organization-id="route.query.organization ? String(route.query.organization) : undefined" />
</template>
