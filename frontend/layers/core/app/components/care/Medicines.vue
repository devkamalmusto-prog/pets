<script setup lang="ts">
import type { Medicine } from '#layers/core/shared/types/schedule'

/** The medicines of one pet, with today's doses to tick off. */
const props = defineProps<{ petId: string, by: Door, base: string }>()
const { t } = useI18n()
const act = useAct()
const api = careApi(props.by, props.petId)
const past = ref(false)
const list = useList(() => api.medicines, { client: true, query: () => ({ status: past.value ? 'past' : null, per_page: 8 }) })

const isMine = (row: Medicine) => (props.by === 'vet') === !!row.by_vet
const stop = (row: Medicine) => act({
  method: 'post',
  to: api.stopMedicine(row.id),
  ask: { title: t('medicine.stop_ask', { name: row.name }), yes: t('medicine.stop_yes'), icon: 'octagon-x', tone: 'red' },
}).then(done => done && list.refresh())
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <UiButton
      :tone="past ? 'brand' : 'line'"
      icon="history"
      :aria-pressed="past"
      @click="past = !past"
    >
      {{ $t('medicine.past') }}
    </UiButton>
    <UiButton
      class="ms-auto"
      icon="plus"
      :to="`${base}/medicines/new`"
    >
      {{ $t('medicine.new') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="pill"
    :title="$t(past ? 'medicine.none_past' : 'medicine.none')"
    :body="past ? undefined : $t('medicine.none_body')"
    @retry="list.refresh"
  >
    <ul class="grid gap-3 lg:grid-cols-2">
      <CareMedicine
        v-for="row in list.items.value"
        :key="row.id"
        :medicine="row"
        :by="by"
        @changed="list.refresh"
      >
        <UiButton
          v-if="isMine(row)"
          tone="ghost"
          size="sm"
          icon="pencil"
          :label="$t('common.edit')"
          :to="`${base}/medicines/${row.id}`"
        />
        <UiButton
          tone="ghost"
          size="sm"
          icon="octagon-x"
          class="text-red"
          :label="$t('medicine.stop')"
          @click="stop(row)"
        />
      </CareMedicine>
    </ul>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
