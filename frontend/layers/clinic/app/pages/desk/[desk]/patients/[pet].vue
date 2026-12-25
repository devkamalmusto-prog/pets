<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { desk: id, pet } = useRoute().params as { desk: string, pet: string }
const { t } = useI18n()
const { age, date } = useFormat()
const { data: row, loading, error, refresh } = useQuery(() => deskApi.patient(id, pet), { client: true, vital: true })
const TABS = [['visits', 'calendar-check'], ['records', 'syringe'], ['bills', 'receipt']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`desk.patient_tabs.${key}`) })))
</script>

<template>
  <ClinicFrame
    v-slot="{ desk }"
    :title="row?.pet.name ?? $t('desk.patient')"
    icon="paw-print"
    :back="`/desk/${id}/patients`"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      :rows="4"
      @retry="refresh"
    >
      <template v-if="row">
        <UiPanel>
          <div class="flex flex-wrap items-center gap-4">
            <UiAvatar
              :media="row.pet.photo"
              :icon="row.pet.species.icon"
              :size="96"
              ring="mint"
            />
            <UiFacts
              class="min-w-60 flex-1"
              :facts="[
                { label: $t('filters.breed'), value: row.pet.breed ?? row.pet.species.name, icon: row.pet.species.icon },
                { label: $t('pet.age'), value: age(row.pet.birth_date), icon: 'cake' },
                { label: $t('pet.code'), value: row.code, icon: 'qr-code', ltr: true },
                { label: $t('bill.client'), value: row.client?.name, icon: 'user' },
              ]"
            />
          </div>
          <div class="flex flex-wrap gap-2">
            <UiButton
              icon="calendar-plus"
              :to="`/desk/${id}/bookings/new?code=${row.code}`"
            >
              {{ $t('desk.write') }}
            </UiButton>
            <SocialMessageButton
              v-if="row.client && (desk.type === 'vet' || desk.abilities.includes('chat'))"
              :person-id="row.client.id"
              :organization-id="desk.type === 'organization' ? desk.profile_id : undefined"
              :as-place="desk.type === 'organization'"
              :name="row.client.name"
            />
            <UiButton
              v-if="row.client?.phone"
              tone="line"
              icon="phone"
              :to="`tel:${row.client.phone}`"
            >
              {{ $t('common.call') }}
            </UiButton>
            <UiButton
              tone="line"
              icon="id-card"
              :to="`/pets/${row.pet.slug}`"
            >
              {{ $t('pet.open_card') }}
            </UiButton>
          </div>
        </UiPanel>
        <UiPanel>
          <UiTabs
            v-model="tab"
            :tabs="tabs"
            :label="row.pet.name"
          />
          <template v-if="tab === 'visits'">
            <UiRows v-if="row.bookings.length">
              <BookingRow
                v-for="one in row.bookings"
                :key="one.id"
                desk
                :booking="one"
                :to="`/desk/${id}/bookings/${one.id}`"
              />
            </UiRows>
            <UiEmpty
              v-else
              icon="calendar-check"
              :title="$t('desk.none_past')"
            />
          </template>
          <template v-else-if="tab === 'records'">
            <UiRows v-if="row.records.length">
              <UiRow
                v-for="record in row.records"
                :key="record.id"
                :icon="record.icon"
                :title="record.title"
                :sub="record.diagnosis ?? $t(`record.kinds.${record.kind}`)"
                :when="date(record.recorded_on)"
                :to="record.rx_url ?? undefined"
              >
                <template #state>
                  <UiTag
                    v-if="record.next_due_on"
                    icon="calendar-clock"
                  >
                    {{ date(record.next_due_on, 'medium') }}
                  </UiTag>
                </template>
              </UiRow>
            </UiRows>
            <UiEmpty
              v-else
              icon="syringe"
              :title="$t('desk.no_records')"
              :body="$t('desk.no_records_body')"
            />
          </template>
          <template v-else>
            <BillRows
              v-if="row.bills.length"
              desk
              :bills="row.bills"
              :base="`/desk/${id}/bills`"
            />
            <UiEmpty
              v-else
              icon="receipt"
              :title="$t('booking.none_bills')"
            />
          </template>
        </UiPanel>
      </template>
    </UiAsync>
  </ClinicFrame>
</template>
