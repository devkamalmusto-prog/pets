<script setup lang="ts">
definePageMeta({ needs: 'medical.sign' })
const { t } = useI18n()
const { time, date, due, number } = useFormat()
const { data, loading, error, refresh } = useQuery(() => vetApi.dashboard, { client: true })
const totals = computed(() => data.value
  ? [
      { icon: 'paw-print', label: t('vet.patients'), value: number(data.value.patients_total) },
      { icon: 'shield-check', label: t('vet.sealed_month'), value: number(data.value.sealed_this_month) },
      { icon: 'syringe', label: t('vet.sealed_total'), value: number(data.value.sealed_total) },
    ]
  : [])
const TABS = [['open', 'key-round'], ['appointments', 'calendar-check'], ['upcoming', 'calendar-clock']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`vet.${key}`), count: data.value?.[key].length })))
usePageSeo(() => ({ title: t('nav.vet_area'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.vet_area')"
    icon="stethoscope"
  >
    <UiButton
      to="/vet/open"
      size="lg"
      icon="key-round"
    >
      {{ $t('vet.open_file') }}
    </UiButton>
  </UiPageHead>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiTotals :totals="totals" />
    <UiPanel v-if="data">
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('nav.vet_area')"
      />
      <UiEmpty
        v-if="!data[tab].length"
        :icon="tab === 'open' ? 'key-round' : 'calendar-check'"
        :title="$t(`vet.no_${tab}`)"
        :body="tab === 'open' ? $t('vet.no_open_body') : undefined"
      />
      <UiRows v-else-if="tab === 'open'">
        <UiRow
          v-for="row in data.open"
          :key="row.pet.id"
          :title="row.pet.name"
          :sub="row.pet.breed ?? row.pet.species.name"
          :when="$t('vet.until', { time: time(row.expires_at) })"
          :to="`/vet/pets/${row.pet.id}`"
        >
          <template #lead>
            <UiAvatar
              :media="row.pet.photo"
              :icon="row.pet.species.icon"
              :size="56"
            />
          </template>
          <UiButton
            :to="`/vet/pets/${row.pet.id}`"
            size="sm"
          >
            {{ $t('common.open') }}
          </UiButton>
        </UiRow>
      </UiRows>
      <UiRows v-else-if="tab === 'appointments'">
        <UiRow
          v-for="row in data.appointments"
          :key="row.id"
          :title="row.pet.name"
          :sub="`${row.title} · ${$t(`record.kinds.${row.kind}`)}`"
          :when="time(row.starts_at)"
        >
          <template #lead>
            <UiAvatar
              :media="row.pet.photo"
              :icon="row.pet.species.icon"
              :size="56"
            />
          </template>
          <template #state>
            <UiTag
              :tone="row.days_left <= 1 ? 'amber' : 'soft'"
              icon="clock"
            >
              {{ due(row.days_left) }}
            </UiTag>
          </template>
        </UiRow>
      </UiRows>
      <UiRows v-else>
        <UiRow
          v-for="row in data.upcoming"
          :key="row.pet.id + row.title"
          :title="row.pet.name"
          :sub="row.title"
          :when="date(row.due_on)"
        >
          <template #lead>
            <UiAvatar
              :media="row.pet.photo"
              :icon="row.pet.species.icon"
              :size="56"
            />
          </template>
        </UiRow>
      </UiRows>
    </UiPanel>
  </UiAsync>
</template>
