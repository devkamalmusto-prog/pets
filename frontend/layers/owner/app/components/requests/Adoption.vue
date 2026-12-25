<script setup lang="ts">
import type { AdoptionRequest } from '#layers/core/shared/types/pets'

const { t } = useI18n()
const act = useAct()
const list = useList(() => ownerApi.adoptions, { client: true, query: () => ({ per_page: 10 }) })
const reading = shallowRef<AdoptionRequest | null>(null)

const answer = (row: AdoptionRequest, to: 'accept' | 'decline') => act({
  method: 'post',
  to: ownerApi.answerAdoption(row.id, to),
  ask: to === 'accept'
    ? { title: t('requests.adopt_accept', { name: row.pet.name, person: row.person.name }), body: t('requests.adopt_accept_body'), yes: t('requests.accept_yes'), icon: 'house-heart', tone: 'mint' }
    : { title: t('requests.decline_ask'), yes: t('requests.decline_yes'), icon: 'circle-x', tone: 'red' },
}).then((done) => {
  if (!done) return
  reading.value = null
  void list.refresh()
})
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
            @click="reading = row"
          />
        </template>
      </RequestsLine>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
  <UiDialog
    v-if="reading"
    :model-value="true"
    :title="$t('requests.adoption_of', { name: reading.pet.name })"
    @update:model-value="reading = null"
  >
    <SocialPersonLine
      :name="reading.person.name"
      :to="`/people/${reading.person.slug}`"
      :avatar="reading.person.avatar"
      :sub="reading.phone ? leftToRight(reading.phone) : undefined"
    >
      <UiButton
        v-if="reading.phone"
        :to="`tel:${reading.phone}`"
        class="ms-auto"
        size="sm"
        icon="phone"
      >
        {{ $t('common.call') }}
      </UiButton>
    </SocialPersonLine>
    <p
      dir="auto"
      class="whitespace-pre-line rounded-tile bg-page p-4"
    >
      {{ reading.message }}
    </p>
    <div
      v-if="reading.incoming && reading.status === 'pending'"
      class="grid grid-cols-2 gap-2"
    >
      <UiButton
        tone="mint"
        icon="check"
        @click="answer(reading, 'accept')"
      >
        {{ $t('requests.accept') }}
      </UiButton>
      <UiButton
        tone="line"
        icon="x"
        @click="answer(reading, 'decline')"
      >
        {{ $t('requests.decline') }}
      </UiButton>
    </div>
  </UiDialog>
</template>
