<script setup lang="ts">
/** Everything that waits for any of the person's pets, in one place. */
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { time, due } = useFormat()
const agenda = useQuery(() => ownerApi.agenda, { client: true })
const reminders = useQuery(() => ownerApi.reminders, { client: true })

const TABS = [['visits', 'calendar-clock'], ['medicines', 'pill'], ['routines', 'syringe']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const counts = computed(() => ({
  visits: agenda.data.value?.appointments.length,
  medicines: agenda.data.value?.medicines.length,
  routines: reminders.data.value?.filter(row => row.days_left <= 7).length,
}))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`agenda.${key}`), count: counts.value[key] })))
usePageSeo(() => ({ title: t('nav.agenda'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.agenda')"
    :sub="$t('agenda.sub')"
    icon="calendar-days"
  />
  <UiPanel>
    <UiTabs
      v-model="tab"
      :tabs="tabs"
      :label="$t('nav.agenda')"
    />
    <DeskNext
      v-if="tab === 'routines'"
      :reminders="reminders"
    />
    <UiAsync
      v-else
      :loading="agenda.loading.value"
      :error="agenda.error.value"
      :empty="tab === 'visits' ? agenda.data.value?.appointments.length === 0 : agenda.data.value?.medicines.length === 0"
      :icon="tab === 'visits' ? 'calendar-check' : 'pill'"
      :title="$t(tab === 'visits' ? 'visit.none' : 'medicine.none')"
      :body="$t('agenda.none_body')"
      @retry="agenda.refresh"
    >
      <UiRows v-if="tab === 'visits'">
        <UiRow
          v-for="row in agenda.data.value?.appointments"
          :key="row.id"
          :title="`${row.pet?.name}: ${row.title}`"
          :sub="[$t(`record.kinds.${row.kind}`), row.by_vet ? $t('visit.by_vet', { name: row.by_vet }) : row.doctor?.name].filter(Boolean).join(' · ')"
          :when="time(row.starts_at)"
          :to="`/app/pets/${row.pet_id}`"
        >
          <template #lead>
            <UiAvatar
              :media="row.pet?.photo"
              :icon="row.pet?.species.icon"
              :size="56"
            />
          </template>
          <template #state>
            <UiTag
              :tone="row.days_left <= 7 ? 'amber' : 'soft'"
              icon="clock"
            >
              {{ due(row.days_left) }}
            </UiTag>
          </template>
          <UiButton
            tone="mint"
            size="sm"
            icon="check"
            :to="`/app/pets/${row.pet_id}/records/new?visit=${row.id}`"
          >
            {{ $t('visit.finish') }}
          </UiButton>
        </UiRow>
      </UiRows>
      <ul
        v-else
        class="grid gap-3 lg:grid-cols-2"
      >
        <CareMedicine
          v-for="row in agenda.data.value?.medicines"
          :key="row.id"
          :medicine="row"
          by="owner"
        >
          <template #lead>
            <UiLink :to="`/app/pets/${row.pet_id}?tab=medicines`">
              <UiAvatar
                :media="row.pet?.photo"
                :name="row.pet?.name"
                :icon="row.pet?.species.icon"
                :size="56"
              />
            </UiLink>
          </template>
        </CareMedicine>
      </ul>
    </UiAsync>
  </UiPanel>
</template>
