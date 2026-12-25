<script setup lang="ts">
import type { ManagedOrganization, ManagedVet, ReviewStatus } from '#layers/core/shared/types/directory'

definePageMeta({ needs: 'directory.review' })
const { t } = useI18n()
const { area, ago } = useFormat()
const TABS = [['organizations', 'building-2'], ['vets', 'stethoscope']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`admin.total.${key}`) })))

const status = ref<string | null>('pending')
const term = ref('')
type Row = ManagedOrganization | ManagedVet
const list = useList<Row>(() => tab.value === 'vets' ? adminApi.vets : adminApi.organizations, { client: true, query: () => ({ status: status.value, q: term.value, per_page: 12 }) })
const nameOf = (row: Row) => 'person' in row ? row.person.name : row.name
const placeOf = (row: Row) => area('person' in row ? row.address : row.branches[0]?.address)
const looks = computed(() => choicesOf(REVIEW_STATUS, (key: ReviewStatus) => t(`review.${key}`)))

const reviewing = shallowRef<Row | null>(null)
usePageSeo(() => ({ title: t('nav.reviews'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.reviews')"
    icon="badge-check"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.reviews')"
    />
    <AdminSearch
      v-model:term="term"
      v-model:status="status"
      :choices="looks"
      :label="$t('admin.status')"
    />
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="badge-check"
      :title="$t(status === 'pending' ? 'admin.no_waiting' : 'common.nothing')"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="row in list.items.value"
          :key="row.id"
          :icon="'icon' in row ? row.icon : 'stethoscope'"
          :title="nameOf(row)"
          :sub="['kind' in row ? $t(`directory.kind.${row.kind}`) : row.specialty?.name, placeOf(row)].filter(Boolean).join(' · ')"
          :when="ago(row.created_at)"
        >
          <template #state>
            <UiTag
              :tone="REVIEW_STATUS[row.status].tone"
              :icon="REVIEW_STATUS[row.status].icon"
            >
              {{ $t(`review.${row.status}`) }}
            </UiTag>
          </template>
          <UiButton
            size="sm"
            :tone="row.status === 'pending' ? 'brand' : 'soft'"
            @click="reviewing = row"
          >
            {{ $t('admin.review') }}
          </UiButton>
        </UiRow>
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
  <AdminReviewDialog
    v-if="reviewing"
    :model-value="true"
    :row="reviewing"
    :kind="tab"
    @update:model-value="reviewing = null"
    @saved="list.refresh"
  />
</template>
