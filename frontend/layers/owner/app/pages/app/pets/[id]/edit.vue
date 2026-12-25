<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const id = String(useRoute().params.id)
const { data: pet, loading, error, refresh } = useQuery(() => ownerApi.pet(id), { client: true, vital: true })
usePageSeo(() => ({ title: t('common.edit'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <template v-if="pet">
      <UiPageHead
        :title="$t('owner.edit', { name: pet.name })"
        icon="pencil"
      >
        <UiButton
          :to="`/app/pets/${id}`"
          tone="ghost"
        >
          {{ $t('common.back') }}
        </UiButton>
      </UiPageHead>
      <PetForm :pet="pet" />
    </template>
  </UiAsync>
</template>
