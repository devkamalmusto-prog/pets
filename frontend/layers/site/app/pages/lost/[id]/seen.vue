<script setup lang="ts">
/** Someone saw a lost pet. No account is needed to say where. */
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: alert, loading, error, refresh } = useQuery(() => openApi.alert(id), { vital: true })
const leave = useLeave()
usePageSeo(() => alert.value && { title: t('lost.i_saw_name', { name: alert.value.pet.name }), hidden: true })
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="alert"
      icon="eye"
      :back="`/lost/${id}`"
      :title="$t('lost.i_saw_name', { name: alert.pet.name })"
      :sub="$t('lost.i_saw_sub')"
    >
      <LostSightingForm
        :alert="alert"
        @saved="leave(`/lost/${id}`)"
      />
    </UiSheet>
  </UiAsync>
</template>
