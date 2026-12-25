<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const localePath = useLocalePath()
usePageSeo(() => ({ title: t('org.new'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('org.new')"
    :sub="$t('org.new_sub')"
    icon="building-2"
  />
  <UiPanel>
    <OrgForm @saved="row => navigateTo(localePath(`/org/${row.id}`))" />
  </UiPanel>
</template>
