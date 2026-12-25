<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const leave = useLeave()
usePageSeo(() => ({ title: t('occasion.new'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    icon="party-popper"
    back="/app/occasions"
    :title="$t('occasion.new')"
    :sub="$t('occasion.new_sub')"
  >
    <OccasionForm @saved="leave(`/app/occasions/${$event.id}`)" />
  </UiSheet>
</template>
