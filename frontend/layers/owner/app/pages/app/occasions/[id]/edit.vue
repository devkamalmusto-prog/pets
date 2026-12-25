<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: occasion, loading, error, refresh } = useQuery(() => ownerApi.occasion(id), { client: true, vital: true })
const leave = useLeave()
usePageSeo(() => ({ title: t('occasion.edit'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="occasion"
      wide
      icon="pencil"
      :back="`/app/occasions/${id}`"
      :title="$t('occasion.edit')"
      :sub="occasion.title"
    >
      <OccasionForm
        :occasion="occasion"
        @saved="leave(`/app/occasions/${id}`)"
      />
    </UiSheet>
  </UiAsync>
</template>
