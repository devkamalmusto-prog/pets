<script setup lang="ts">
const list = useList(() => ownerApi.matings, { client: true, query: () => ({ per_page: 10 }) })
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="heart"
    :title="$t('requests.none_family')"
    :body="$t('requests.none_family_body')"
    @retry="list.refresh"
  >
    <UiRows>
      <FamilyMating
        v-for="row in list.items.value"
        :key="row.id"
        :mating="row"
        @changed="list.refresh"
      />
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
