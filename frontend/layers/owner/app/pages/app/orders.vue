<script setup lang="ts">
/** Everything the person ordered for a collar, and how far each has come. */
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { date, area } = useFormat()
const list = useList(() => ownerApi.orders, { client: true, query: () => ({ per_page: 8 }) })
usePageSeo(() => ({ title: t('nav.orders'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.orders')"
    :sub="$t('order.sub')"
    icon="package"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="printer"
    :title="$t('order.none')"
    :body="$t('order.none_body')"
    tall
    @retry="list.refresh"
  >
    <template #action>
      <UiButton
        to="/app"
        icon="qr-code"
      >
        {{ $t('order.start') }}
      </UiButton>
    </template>
    <ul class="grid gap-3 lg:grid-cols-2 lg:gap-4">
      <li
        v-for="row in list.items.value"
        :key="row.id"
        class="flex flex-col gap-4 rounded-panel bg-card p-4 line-inset md:p-5"
      >
        <div class="flex items-center gap-4">
          <div class="grid size-24 shrink-0 place-items-center rounded-tile bg-page p-1.5 md:size-32">
            <QrTag
              :value="row.code_url"
              :look="row.look"
              :name="row.pet.name"
              :icon="row.pet.species.icon"
              :photo="row.pet.photo"
              class="max-h-full w-full"
            />
          </div>
          <div class="min-w-0 flex-1">
            <b class="block text-lg leading-snug">{{ row.product.name }} × {{ row.quantity }}</b>
            <p class="text-mute">
              {{ row.pet.name }} · {{ date(row.created_at, 'medium') }}
            </p>
            <p class="text-[0.9375rem]">
              {{ $t('order.to', { name: row.receiver, area: area(row.address) }) }}
            </p>
            <UiTag
              class="mt-1.5"
              :tone="ORDER_STATUS[row.status].tone"
              :icon="ORDER_STATUS[row.status].icon"
            >
              {{ $t(`order.status.${row.status}`) }}
            </UiTag>
          </div>
        </div>
        <TagTrack
          v-if="row.status !== 'cancelled'"
          :status="row.status"
        />
        <p
          v-if="row.tracking"
          class="flex items-center gap-2 font-bold"
        >
          <UiIcon name="truck" />{{ $t('order.tracking') }}: <bdi dir="ltr">{{ row.tracking }}</bdi>
        </p>
      </li>
    </ul>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
