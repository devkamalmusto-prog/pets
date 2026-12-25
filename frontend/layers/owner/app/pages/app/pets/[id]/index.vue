<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const id = String(useRoute().params.id)
usePageSeo(() => ({ title: t('nav.my_pets'), hidden: true }))
</script>

<template>
  <DeskView :id="id" />
</template>
