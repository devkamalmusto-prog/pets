<script setup lang="ts">
import type { CareStay, Pet } from '#layers/core/shared/types/pets'

/** Handing the pet to someone for some days, with a guide link that closes on its own. */
const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const share = useShare()
const list = useQuery(() => ownerApi.care(props.pet.id), { client: true })

const changed = () => Promise.all([list.refresh(), emit('changed')])
const close = (stay: CareStay) => act({
  method: 'post',
  to: ownerApi.closeCare(props.pet.id, stay.id),
  ask: { title: t('stay.close_ask', { name: stay.caretaker_name }), body: t('stay.close_body'), yes: t('stay.close_yes'), icon: 'hand-heart' },
}).then(done => done && changed())
</script>

<template>
  <div class="flex justify-end">
    <UiButton
      icon="plus"
      :to="`/app/pets/${pet.id}/care/new`"
    >
      {{ $t('stay.start') }}
    </UiButton>
  </div>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.data.value?.length === 0"
    icon="hand-heart"
    :title="$t('stay.none')"
    :body="$t('stay.none_body')"
    @retry="list.refresh"
  >
    <UiRows>
      <UiRow
        v-for="stay in list.data.value"
        :key="stay.id"
        icon="hand-heart"
        :title="stay.caretaker_name"
        :sub="stay.notes"
        :when="$t('stay.dates', { from: date(stay.starts_on, 'medium'), to: date(stay.ends_on, 'medium') })"
      >
        <template #state>
          <UiTag
            :tone="stay.is_open ? 'mint' : 'soft'"
            :icon="stay.is_open ? 'circle-check' : 'clock'"
          >
            {{ $t(stay.is_open ? 'stay.open' : 'stay.closed') }}
          </UiTag>
        </template>
        <template v-if="stay.is_open">
          <UiButton
            size="sm"
            icon="share-2"
            :label="$t('stay.share')"
            @click="share($t('care.guide_for', { name: pet.name }), stay.url)"
          />
          <UiButton
            tone="line"
            size="sm"
            @click="close(stay)"
          >
            {{ $t('stay.close') }}
          </UiButton>
        </template>
      </UiRow>
    </UiRows>
  </UiAsync>
</template>
