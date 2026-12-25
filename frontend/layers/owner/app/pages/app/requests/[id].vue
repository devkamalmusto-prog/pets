<script setup lang="ts">
/** One adoption request: who asks, their words, and the answer. */
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { ago } = useFormat()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => ownerApi.adoption(id), { client: true, vital: true })

const answer = (to: 'accept' | 'decline') => act({
  method: 'post',
  to: ownerApi.answerAdoption(id, to),
  ask: to === 'accept'
    ? { title: t('requests.adopt_accept', { name: row.value!.pet.name, person: row.value!.person.name }), body: t('requests.adopt_accept_body'), yes: t('requests.accept_yes'), icon: 'house-heart', tone: 'mint' }
    : { title: t('requests.decline_ask'), yes: t('requests.decline_yes'), icon: 'circle-x', tone: 'red' },
}).then(done => done && refresh())
usePageSeo(() => ({ title: t('nav.requests'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="row"
      icon="house-heart"
      back="/app/requests"
      :title="$t('requests.adoption_of', { name: row.pet.name })"
      :sub="ago(row.created_at)"
    >
      <template #actions>
        <UiTag
          :tone="REQUEST_STATUS[row.status].tone"
          :icon="REQUEST_STATUS[row.status].icon"
        >
          {{ $t(`requests.status.${row.status}`) }}
        </UiTag>
        <UiAvatar
          :media="row.pet.photo"
          :name="row.pet.name"
          :icon="row.pet.species.icon"
          :size="72"
        />
      </template>
      <SocialPersonLine
        :name="row.person.name"
        :to="`/people/${row.person.slug}`"
        :avatar="row.person.avatar"
        :sub="row.phone ? leftToRight(row.phone) : undefined"
      >
        <UiButton
          v-if="row.phone"
          :to="`tel:${row.phone}`"
          class="ms-auto"
          size="sm"
          icon="phone"
        >
          {{ $t('common.call') }}
        </UiButton>
      </SocialPersonLine>
      <p
        dir="auto"
        class="whitespace-pre-line rounded-tile bg-page p-4 text-lg"
      >
        {{ row.message }}
      </p>
      <div
        v-if="row.incoming && row.status === 'pending'"
        class="grid grid-cols-2 gap-2"
      >
        <UiButton
          tone="mint"
          size="lg"
          icon="check"
          @click="answer('accept')"
        >
          {{ $t('requests.accept') }}
        </UiButton>
        <UiButton
          tone="line"
          size="lg"
          icon="x"
          @click="answer('decline')"
        >
          {{ $t('requests.decline') }}
        </UiButton>
      </div>
    </UiSheet>
  </UiAsync>
</template>
