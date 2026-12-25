<script setup lang="ts">
import type { Pet, RecordKind, Reminder } from '#layers/core/shared/types/pets'

/** Everything about one pet: its card, what is due, quick access and the tabs. */
const props = defineProps<{ id: string }>()
const { t } = useI18n()
const { due, weight } = useFormat()
const { data: pet, loading, error, refresh } = useQuery(() => ownerApi.pet(props.id), { client: true })
const reminders = useQuery(() => ownerApi.due(props.id), { client: true })

const TABS = [['next', 'calendar-clock'], ['records', 'syringe'], ['family', 'network'], ['doctors', 'stethoscope'], ['care', 'hand-heart'], ['card', 'id-card']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`owner.tabs.${key}`), count: key === 'next' ? reminders.data.value?.filter(row => row.days_left <= 7).length : undefined })))

const next = computed(() => reminders.data.value?.[0])
const lost = computed(() => pet.value?.status === 'lost')
const facts = computed(() => pet.value ? [{ label: t('pet.weight'), value: weight(pet.value.weight_kg) }, { label: t('pet.chip'), value: pet.value.microchip_number, ltr: true }] : [])

const showQr = ref(false)
const showPin = ref(false)
const quick = computed(() => [
  { icon: 'syringe', label: t('owner.tabs.records'), go: () => tab.value = 'records' },
  { icon: 'network', label: t('owner.tabs.family'), go: () => tab.value = 'family' },
  { icon: 'qr-code', label: t('owner.quick.qr'), go: () => showQr.value = true },
  { icon: 'key-round', label: t('owner.quick.pin'), go: () => showPin.value = true },
  { icon: 'hospital', label: t('owner.quick.clinic'), to: `/directory?kind=clinic${pet.value?.address.governorate ? `&governorate_id=${pet.value.address.governorate.id}` : ''}` },
  lost.value
    ? { icon: 'heart-handshake', label: t('owner.quick.lost_open'), to: `/app/pets/${props.id}/lost`, urgent: true }
    : { icon: 'siren', label: t('owner.quick.lost'), to: `/app/pets/${props.id}/lost`, urgent: true },
])

/** A due date that was met opens the record form with its details already in. */
const finishing = shallowRef<{ kind: RecordKind, title: string, protocol_id: string | null } | null>(null)
const finish = (row: Reminder) => finishing.value = { kind: row.kind, title: row.title, protocol_id: row.protocol_id }
const doctors = useQuery(() => ownerApi.doctors(props.id), { client: true, when: () => !!finishing.value })

const seen = ref(0)
async function changed() {
  seen.value++
  await Promise.all([refresh(), reminders.refresh()])
}
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="pet">
      <div class="grid items-stretch gap-3 lg:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)] lg:gap-4.5">
        <PetPassport
          :pet="(pet as Pet)"
          :code="pet.qr.url"
          :facts="facts"
          eager
        >
          <PetStrip
            v-if="lost"
            icon="map-pin"
            :title="$t('owner.strip.lost')"
            :sub="$t('owner.strip.lost_sub')"
          >
            <UiButton
              tone="light"
              size="sm"
              :to="`/app/pets/${id}/lost`"
            >
              {{ $t('common.open') }}
            </UiButton>
          </PetStrip>
          <PetStrip
            v-else-if="next"
            :icon="next.icon"
            :title="next.title"
            :sub="due(next.days_left)"
          >
            <UiButton
              tone="light"
              size="sm"
              @click="tab = 'next'"
            >
              {{ $t('owner.tabs.next') }}
            </UiButton>
          </PetStrip>
          <PetStrip
            v-else
            icon="calendar-check"
            :title="$t('owner.strip.clear')"
            :sub="$t('owner.strip.clear_sub')"
          />
        </PetPassport>
        <div class="grid grid-cols-3 gap-2.5 lg:gap-3">
          <component
            :is="item.to ? resolveComponent('UiLink') : 'button'"
            v-for="item in quick"
            :key="item.label"
            :to="item.to"
            :type="item.to ? undefined : 'button'"
            class="flex min-h-28 flex-col items-center justify-center gap-2 rounded-tile bg-card p-2 text-center font-bold leading-tight line-inset hover:bg-well"
            :class="item.urgent ? 'text-red' : 'text-brand'"
            @click="item.go?.()"
          >
            <UiIcon
              :name="item.icon"
              :size="44"
            />
            <span :class="{ 'text-ink': !item.urgent }">{{ item.label }}</span>
          </component>
        </div>
      </div>
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="pet.name"
        />
        <DeskNext
          v-if="tab === 'next'"
          :reminders="reminders"
          @finish="finish"
        />
        <DeskRecords
          v-else-if="tab === 'records'"
          :key="seen"
          :pet="pet"
          @changed="changed"
        />
        <DeskFamily
          v-else-if="tab === 'family'"
          :pet="pet"
        />
        <DeskDoctors
          v-else-if="tab === 'doctors'"
          :pet="pet"
        />
        <DeskCare
          v-else-if="tab === 'care'"
          :pet="pet"
          @changed="refresh"
        />
        <DeskCard
          v-else
          :pet="pet"
          @changed="refresh"
        />
      </UiPanel>
      <DeskQr
        v-if="showQr"
        v-model="showQr"
        :pet="pet"
      />
      <DeskPin
        v-if="showPin"
        v-model="showPin"
        :pet="pet"
      />
      <RecordForm
        v-if="finishing"
        :model-value="true"
        by="owner"
        :to="ownerApi.addRecord(id)"
        :species-id="pet.species.id"
        :preset="finishing"
        :doctors="doctors.data.value ?? []"
        @update:model-value="finishing = null"
        @saved="changed"
      />
    </template>
  </UiAsync>
</template>
