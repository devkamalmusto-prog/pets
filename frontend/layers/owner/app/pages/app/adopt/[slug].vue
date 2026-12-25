<script setup lang="ts">
/** Asking to adopt: the pet on one side, a few words about the new home on the other. */
definePageMeta({ needs: 'account' })
const slug = String(useRoute().params.slug)
const { t } = useI18n()
const { data: card, loading, error, refresh } = useQuery(() => openApi.card(slug), { client: true, vital: true })
usePageSeo(() => ({ title: t('adopt.ask'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="card"
      icon="house-heart"
      :back="`/pets/${slug}`"
      :title="$t('adopt.form_title', { name: card.name })"
      :sub="$t('adopt.free')"
    >
      <template #actions>
        <UiAvatar
          :media="card.photo"
          :name="card.name"
          :icon="card.species.icon"
          :size="72"
        />
      </template>
      <RequestsAdoptForm :card="card" />
    </UiSheet>
  </UiAsync>
</template>
