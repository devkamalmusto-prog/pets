<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const id = String(useRoute().params.id)
const { data: pet, loading, error, refresh } = useQuery(() => ownerApi.pet(id), { client: true, vital: true })
const alert = useQuery(() => ownerApi.alert(id), { client: true })
const changed = () => Promise.all([refresh(), alert.refresh()])
usePageSeo(() => ({ title: t('lost.report'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading || alert.busy.value && !alert.data.value"
    :error="error ?? alert.error.value"
    @retry="changed"
  >
    <template v-if="pet">
      <UiPageHead
        :title="$t(alert.data.value ? 'report.open_title' : 'report.title', { name: pet.name })"
        :sub="alert.data.value ? undefined : $t('report.sub')"
        icon="siren"
      >
        <UiButton
          :to="`/app/pets/${id}`"
          tone="ghost"
        >
          {{ $t('common.back') }}
        </UiButton>
      </UiPageHead>
      <ReportOpen
        v-if="alert.data.value"
        :alert="alert.data.value"
        @changed="changed"
      />
      <ReportForm
        v-else
        :pet="pet"
        @saved="changed"
      />
    </template>
  </UiAsync>
</template>
