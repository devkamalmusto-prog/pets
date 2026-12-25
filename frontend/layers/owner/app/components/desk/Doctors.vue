<script setup lang="ts">
import type { Doctor, Pet } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet }>()
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const list = useQuery(() => ownerApi.doctors(props.pet.id), { client: true })
const writing = shallowRef<{ doctor: Doctor | null } | null>(null)

const remove = (doctor: Doctor) => act({
  method: 'delete',
  to: ownerApi.doctor(props.pet.id, doctor.id),
  ask: { title: t('doctors.delete_ask', { name: doctor.name }), body: t('doctors.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
}).then(done => done && list.refresh())
</script>

<template>
  <div class="flex justify-end gap-2">
    <UiButton
      to="/vets"
      tone="soft"
      icon="search"
    >
      {{ $t('doctors.find') }}
    </UiButton>
    <UiButton
      icon="plus"
      @click="writing = { doctor: null }"
    >
      {{ $t('doctors.add') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.data.value?.length === 0"
    icon="stethoscope"
    :title="$t('doctors.none')"
    :body="$t('doctors.none_body')"
    @retry="list.refresh"
  >
    <ul class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
      <li
        v-for="doctor in list.data.value"
        :key="doctor.id"
        class="flex flex-col gap-3 rounded-tile bg-page p-4"
      >
        <div class="flex items-center gap-3">
          <UiWell
            icon="stethoscope"
            :size="60"
            :tone="doctor.is_primary ? 'mint' : 'brand'"
          />
          <div class="min-w-0 flex-1">
            <b class="block truncate text-lg">{{ doctor.name }}</b>
            <p class="truncate text-sm text-mute">
              {{ [doctor.clinic_name, doctor.visits_count ? $t('doctors.visits', { n: doctor.visits_count }, doctor.visits_count) : ''].filter(Boolean).join(' · ') }}
            </p>
          </div>
        </div>
        <div class="flex flex-wrap gap-1.5">
          <UiTag
            v-if="doctor.is_primary"
            tone="mint"
            icon="star"
          >
            {{ $t('doctors.primary') }}
          </UiTag>
          <UiTag
            v-if="doctor.last_visit_on"
            icon="calendar-days"
          >
            {{ $t('doctors.last', { date: date(doctor.last_visit_on, 'medium') }) }}
          </UiTag>
        </div>
        <div class="mt-auto flex gap-1.5">
          <UiButton
            v-if="doctor.phone"
            :to="`tel:${doctor.phone}`"
            size="sm"
            icon="phone"
            class="flex-1"
          >
            {{ $t('common.call') }}
          </UiButton>
          <UiButton
            v-if="doctor.vet_slug"
            :to="`/vets/${doctor.vet_slug}`"
            size="sm"
            tone="soft"
            icon="user"
            :label="$t('directory.open')"
          />
          <UiButton
            size="sm"
            tone="ghost"
            icon="pencil"
            :label="$t('common.edit')"
            @click="writing = { doctor }"
          />
          <UiButton
            size="sm"
            tone="ghost"
            icon="trash-2"
            class="text-red"
            :label="$t('common.delete')"
            @click="remove(doctor)"
          />
        </div>
      </li>
    </ul>
  </UiAsync>
  <DeskDoctorForm
    v-if="writing"
    :model-value="true"
    :pet-id="pet.id"
    :doctor="writing.doctor"
    @update:model-value="writing = null"
    @saved="list.refresh"
  />
</template>
