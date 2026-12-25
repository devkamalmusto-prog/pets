<script setup lang="ts">
import type { Transfer } from '#layers/core/shared/types/pets'

const { t } = useI18n()
const act = useAct()
const list = useList(() => ownerApi.transfers, { client: true, query: () => ({ per_page: 10 }) })

const LOOKS = {
  accept: { icon: 'circle-check', tone: 'mint' },
  decline: { icon: 'circle-x', tone: 'red' },
  cancel: { icon: 'ban', tone: 'red' },
} as const
const answer = (row: Transfer, to: keyof typeof LOOKS) => act({
  method: 'post',
  to: ownerApi.answerTransfer(row.id, to),
  ask: { title: t(`requests.transfer_${to}`, { name: row.pet.name }), body: to === 'accept' ? t('requests.transfer_accept_body') : undefined, yes: t(`requests.${to}_yes`), ...LOOKS[to] },
}).then(done => done && list.refresh())
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="arrow-left-right"
    :title="$t('requests.none_transfers')"
    @retry="list.refresh"
  >
    <UiRows>
      <RequestsLine
        v-for="row in list.items.value"
        :key="row.id"
        :request="row"
        :title="$t(row.incoming ? 'requests.transfer_in' : 'requests.transfer_out', { name: row.pet.name, person: row.incoming ? row.from.name : row.to.name })"
        :sub="row.message"
      >
        <template v-if="row.incoming">
          <UiButton
            tone="mint"
            size="sm"
            icon="check"
            @click="answer(row, 'accept')"
          >
            {{ $t('requests.accept') }}
          </UiButton>
          <UiButton
            tone="line"
            size="sm"
            icon="x"
            :label="$t('requests.decline')"
            @click="answer(row, 'decline')"
          />
        </template>
        <UiButton
          v-else
          tone="line"
          size="sm"
          @click="answer(row, 'cancel')"
        >
          {{ $t('requests.cancel') }}
        </UiButton>
      </RequestsLine>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
