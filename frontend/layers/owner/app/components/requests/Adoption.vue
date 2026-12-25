<script setup lang="ts">
/** Adoption requests, sent and received. Each opens on its own page. */
const list = useList(() => ownerApi.adoptions, { client: true, query: () => ({ per_page: 10 }) })
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="house-heart"
    :title="$t('requests.none_adoption')"
    @retry="list.refresh"
  >
    <UiRows>
      <RequestsLine
        v-for="row in list.items.value"
        :key="row.id"
        :request="row"
        :title="row.incoming ? $t('requests.wants', { person: row.person.name, name: row.pet.name }) : $t('requests.you_want', { name: row.pet.name })"
        :sub="row.message"
      >
        <template #always>
          <UiButton
            tone="soft"
            size="sm"
            icon="eye"
            :label="$t('common.open')"
            :to="`/app/requests/${row.id}`"
          />
        </template>
      </RequestsLine>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
