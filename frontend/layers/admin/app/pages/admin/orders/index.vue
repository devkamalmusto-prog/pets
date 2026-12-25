<script setup lang="ts">
import type { OrderStatus } from '#layers/core/shared/types/tags'

definePageMeta({ needs: 'billing.manage' })
const { t } = useI18n()
const { area, ago } = useFormat()
const status = ref<string | null>('paid')
const term = ref('')
const list = useList(() => adminApi.orders, { client: true, query: () => ({ status: status.value, q: term.value, per_page: 12 }) })
const looks = computed(() => choicesOf(ORDER_STATUS, (key: OrderStatus) => t(`order.status.${key}`)))
usePageSeo(() => ({ title: t('nav.orders'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.orders')"
    icon="printer"
  >
    <UiButton
      to="/admin/lists?list=print_products"
      tone="soft"
      icon="tag"
    >
      {{ $t('admin.list.print_products') }}
    </UiButton>
  </UiPageHead>
  <UiPanel>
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
      icon="printer"
      :title="$t(status === 'paid' ? 'admin.no_orders' : 'common.nothing')"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="row in list.items.value"
          :key="row.id"
          :icon="row.product.icon"
          :title="`${row.product.name} × ${row.quantity}`"
          :sub="[row.pet.name, row.receiver, area(row.address)].filter(Boolean).join(' · ')"
          :when="ago(row.created_at)"
          :to="`/admin/orders/${row.id}`"
        >
          <template #state>
            <UiTag
              :tone="ORDER_STATUS[row.status].tone"
              :icon="ORDER_STATUS[row.status].icon"
            >
              {{ $t(`order.status.${row.status}`) }}
            </UiTag>
          </template>
          <UiButton
            size="sm"
            :tone="row.next_status ? 'brand' : 'soft'"
            :to="`/admin/orders/${row.id}`"
          >
            {{ $t('common.open') }}
          </UiButton>
        </UiRow>
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
