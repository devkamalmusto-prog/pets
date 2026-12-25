<script setup lang="ts">
import type { PedigreeClaim } from '#layers/core/shared/types/pets'

const { t } = useI18n()
const act = useAct()
const list = useList(() => ownerApi.claims, { client: true, query: () => ({ per_page: 10 }) })
const say = (row: PedigreeClaim) => t(row.newborns ? 'requests.litter_of' : `requests.${row.role}_of`, { parent: row.parent.name, name: row.pet.name, n: row.newborns }, row.newborns || 1)
const answer = (row: PedigreeClaim, approve: boolean) => act({
  method: 'post',
  to: ownerApi.answerClaim(row.id),
  body: { approve },
  ask: { title: t(approve ? 'requests.claim_yes' : 'requests.claim_no'), body: say(row), yes: t(approve ? 'requests.accept_yes' : 'requests.decline_yes'), icon: 'network', tone: approve ? 'mint' : 'red' },
}).then(done => done && list.refresh())
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="network"
    :title="$t('requests.none_pedigree')"
    @retry="list.refresh"
  >
    <UiRows>
      <RequestsLine
        v-for="row in list.items.value"
        :key="row.id"
        :request="row"
        :title="say(row)"
        :sub="row.person.name"
      >
        <template v-if="row.incoming">
          <UiButton
            tone="mint"
            size="sm"
            icon="check"
            @click="answer(row, true)"
          >
            {{ $t('requests.accept') }}
          </UiButton>
          <UiButton
            tone="line"
            size="sm"
            icon="x"
            :label="$t('requests.decline')"
            @click="answer(row, false)"
          />
        </template>
      </RequestsLine>
    </UiRows>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
