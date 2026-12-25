<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const list = useList(() => ownerApi.occasions, { client: true, query: () => ({ per_page: 9 }) })
usePageSeo(() => ({ title: t('nav.occasions'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.occasions')"
    :sub="$t('occasion.mine_sub')"
    icon="party-popper"
  >
    <UiButton
      to="/occasions"
      tone="soft"
      icon="globe"
    >
      {{ $t('occasion.public_list') }}
    </UiButton>
    <UiButton
      to="/app/occasions/new"
      icon="plus"
    >
      {{ $t('occasion.new') }}
    </UiButton>
  </UiPageHead>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="party-popper"
    :title="$t('occasion.none_mine')"
    :body="$t('occasion.none_mine_body')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <OccasionCard
        v-for="occasion in list.items.value"
        :key="occasion.id"
        :occasion="occasion"
        :to="`/app/occasions/${occasion.id}`"
      />
    </UiGrid>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
