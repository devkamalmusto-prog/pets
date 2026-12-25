<script setup lang="ts">
/** The request of one organization or one vet, with its papers and the decision. */
definePageMeta({ needs: 'directory.review' })
const { params } = useRoute()
const { t } = useI18n()
const kind = params.kind === 'vets' ? 'vets' : 'organizations'
const { data: row, loading, error, refresh } = useQuery(() => adminApi.waitingRow(kind, String(params.id)), { client: true, vital: true })
const name = computed(() => row.value ? 'person' in row.value ? row.value.person.name : row.value.name : '')
const back = `/admin/reviews${kind === 'vets' ? '?tab=vets' : ''}`
const leave = useLeave()
usePageSeo(() => ({ title: name.value || t('nav.reviews'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      wide
      :icon="'icon' in row ? row.icon : 'stethoscope'"
      :back="back"
      :title="name"
      :sub="'kind' in row ? $t(`directory.kind.${row.kind}`) : row.specialty?.name"
    >
      <template #actions>
        <UiTag
          :tone="REVIEW_STATUS[row.status].tone"
          :icon="REVIEW_STATUS[row.status].icon"
        >
          {{ $t(`review.${row.status}`) }}
        </UiTag>
      </template>
      <AdminReviewForm
        :row="row"
        :kind="kind"
        @saved="leave(back)"
      />
    </UiSheet>
  </UiAsync>
</template>
