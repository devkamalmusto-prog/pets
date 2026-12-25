<script setup lang="ts">
import type { MedicalRecord, Pet, RecordKind } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { weight } = useFormat()
const act = useAct()
const api = useApi()
const care = careApi('owner', props.pet.id)
const { explain } = useToast()

const kind = ref<RecordKind | null>(null)
const trashed = ref(false)
const list = useList(() => care.records, { client: true, query: () => ({ kind: kind.value, trashed: trashed.value ? 1 : null, per_page: 8 }) })
const weights = useQuery(() => ownerApi.weights(props.pet.id), { client: true, when: () => kind.value === 'weight' })
const kinds = computed(() => choicesOf(RECORD_KINDS, key => t(`record.kinds.${key}`)))

const base = `/app/pets/${props.pet.id}/records`

const changed = () => emit('changed')
const restore = (record: MedicalRecord) => act({ method: 'post', to: ownerApi.restoreRecord(props.pet.id, record.id), ask: { title: t('record.restore_ask', { title: record.title }), yes: t('common.yes_restore'), icon: 'undo-2', tone: 'mint' } }).then(done => done && changed())
const remove = (record: MedicalRecord) => act({
  method: 'delete',
  to: care.record(record.id),
  ask: { title: t('record.delete_ask', { title: record.title }), body: t('record.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
  undo: () => api.send('post', ownerApi.restoreRecord(props.pet.id, record.id)).then(changed, explain),
}).then(done => done && changed())
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <UiSelect
      v-model="kind"
      icon="funnel"
      class="min-w-52 flex-1 md:flex-none"
      :options="kinds"
      :placeholder="$t('record.kind')"
    />
    <UiButton
      :tone="trashed ? 'brand' : 'line'"
      icon="trash-2"
      :aria-pressed="trashed"
      @click="trashed = !trashed"
    >
      {{ $t('common.deleted') }}
    </UiButton>
    <UiButton
      class="ms-auto"
      icon="plus"
      :to="`${base}/new`"
    >
      {{ $t('record.new') }}
    </UiButton>
  </div>
  <UiTrend
    v-if="kind === 'weight' && weights.data.value?.length"
    :points="weights.data.value.map(point => ({ on: point.on, value: point.kg }))"
    :label="$t('record.weight_trend')"
    :format="value => weight(value)"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="syringe"
    :title="$t(trashed ? 'record.none_deleted' : 'record.none')"
    @retry="list.refresh"
  >
    <UiRows>
      <RecordLine
        v-for="record in list.items.value"
        :key="record.id"
        :record="record"
        :to="`${base}/${record.id}`"
      >
        <UiButton
          v-if="record.deleted_at"
          tone="soft"
          size="sm"
          icon="undo-2"
          @click="restore(record)"
        >
          {{ $t('common.restore') }}
        </UiButton>
        <template v-else-if="!record.sealed">
          <UiButton
            tone="ghost"
            size="sm"
            icon="pencil"
            :label="$t('record.edit')"
            :to="`${base}/${record.id}/edit`"
          />
          <UiButton
            tone="ghost"
            size="sm"
            icon="trash-2"
            class="text-red"
            :label="$t('common.delete')"
            @click="remove(record)"
          />
        </template>
      </RecordLine>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
