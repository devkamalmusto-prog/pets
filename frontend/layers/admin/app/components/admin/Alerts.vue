<script setup lang="ts">
const { area, ago } = useFormat()
const term = ref('')
const status = ref<string | null>('active')
const list = useList(() => adminApi.alerts, { client: true, query: () => ({ status: status.value, q: term.value, per_page: 10 }) })
const STATES = { active: 'siren', found: 'heart-handshake', cancelled: 'ban' } as const
</script>

<template>
  <AdminSearch
    v-model:term="term"
    v-model:status="status"
    :choices="choicesOf(STATES, key => $t(`admin.alert.${key}`))"
    :label="$t('admin.status')"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="siren"
    :title="$t('admin.no_alerts')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="row in list.items.value"
        :key="row.id"
        :title="row.pet.name"
        :sub="area(row.address)"
        :when="ago(row.last_seen_at)"
        :to="`/lost/${row.id}`"
      >
        <template #lead>
          <UiAvatar
            :media="row.pet.photo"
            :icon="row.pet.species.icon"
            :size="56"
          />
        </template>
        <template #state>
          <UiTag icon="radar">
            {{ $t('unit.km', { n: row.radius_km }) }}
          </UiTag>
          <UiTag icon="bell">
            {{ $t('admin.notified', { n: row.notified_count }) }}
          </UiTag>
          <UiTag
            v-if="row.sightings_count"
            tone="mint"
            icon="eye"
          >
            {{ $t('admin.sightings', { n: row.sightings_count }) }}
          </UiTag>
        </template>
      </UiRow>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
