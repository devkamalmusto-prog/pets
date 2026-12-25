<script setup lang="ts">
import type { OccasionGuest } from '#layers/core/shared/types/occasions'

/** The occasion as its host and its guests see it, with the answers that wait for them. */
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const act = useAct()
const { data: occasion, loading, error, refresh } = useQuery(() => ownerApi.occasion(id), { client: true, vital: true })

/** A request waits for the host, an invitation waits for the guest. */
const waitsForMe = (guest: OccasionGuest) => guest.status === 'pending' && (guest.asked_to_join ? !!occasion.value?.hosting : guest.mine)
const lines = computed(() => occasion.value?.guests?.filter(guest => guest.status === 'pending' || guest.mine || occasion.value?.hosting) ?? [])

const answer = (guest: OccasionGuest, approve: boolean) => act({
  method: 'post',
  to: ownerApi.answerGuest(guest.id),
  body: { approve },
  ask: { title: t(approve ? 'occasion.accept_ask' : 'occasion.decline_ask', { name: guest.pet.name }), yes: t(approve ? 'requests.accept_yes' : 'requests.decline_yes'), icon: approve ? 'check' : 'x', tone: approve ? 'mint' : 'red' },
}).then(done => done && refresh())
const drop = (guest: OccasionGuest) => act({
  method: 'delete',
  to: ownerApi.leaveOccasion(guest.id),
  ask: { title: t('occasion.leave_ask', { name: guest.pet.name }), yes: t('occasion.leave_yes'), icon: 'log-out', tone: 'red' },
}).then(done => done && refresh())
const cancel = () => act({
  method: 'post',
  to: ownerApi.cancelOccasion(id),
  ask: { title: t('occasion.cancel_ask', { title: occasion.value!.title }), body: t('occasion.cancel_body'), yes: t('occasion.cancel_yes'), icon: 'ban', tone: 'red' },
}).then(done => done && refresh())
usePageSeo(() => ({ title: occasion.value?.title ?? t('nav.occasions'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="occasion">
      <div class="flex flex-wrap items-center gap-2">
        <UiButton
          to="/app/occasions"
          tone="soft"
          icon="arrow-left"
          class="me-auto rtl:[&_svg]:-scale-x-100"
        >
          {{ $t('nav.occasions') }}
        </UiButton>
        <template v-if="occasion.hosting && !occasion.cancelled">
          <UiButton
            tone="soft"
            icon="pencil"
            :to="`/app/occasions/${id}/edit`"
          >
            {{ $t('common.edit') }}
          </UiButton>
          <UiButton
            tone="line"
            icon="ban"
            class="text-red"
            @click="cancel"
          >
            {{ $t('occasion.cancel') }}
          </UiButton>
        </template>
      </div>
      <OccasionView :occasion="occasion">
        <UiButton
          v-if="occasion.hosting && !occasion.cancelled && occasion.kind !== 'marriage'"
          tone="mint"
          size="lg"
          icon="user-plus"
          :to="`/app/occasions/${id}/invite`"
        >
          {{ $t('occasion.invite') }}
        </UiButton>
        <SocialShareButton
          v-if="occasion.is_public"
          :title="occasion.title"
          :path="`/occasions/${occasion.slug}`"
        />
        <template #guests>
          <UiRows v-if="lines.length">
            <UiRow
              v-for="guest in lines"
              :key="guest.id"
              :title="guest.pet.name"
              :sub="$t(guest.asked_to_join ? 'occasion.asked' : 'occasion.invited')"
            >
              <template #lead>
                <UiAvatar
                  :media="guest.pet.photo"
                  :icon="guest.pet.species.icon"
                  :size="48"
                />
              </template>
              <template v-if="waitsForMe(guest)">
                <UiButton
                  tone="mint"
                  size="sm"
                  icon="check"
                  :label="$t('requests.accept')"
                  @click="answer(guest, true)"
                />
                <UiButton
                  tone="line"
                  size="sm"
                  icon="x"
                  :label="$t('requests.decline')"
                  @click="answer(guest, false)"
                />
              </template>
              <template v-else>
                <UiTag
                  :tone="REQUEST_STATUS[guest.status].tone"
                  :icon="REQUEST_STATUS[guest.status].icon"
                >
                  {{ $t(`requests.status.${guest.status}`) }}
                </UiTag>
                <UiButton
                  v-if="!occasion.cancelled"
                  tone="ghost"
                  size="sm"
                  icon="log-out"
                  class="text-red"
                  :label="$t('occasion.leave')"
                  @click="drop(guest)"
                />
              </template>
            </UiRow>
          </UiRows>
        </template>
      </OccasionView>
    </template>
  </UiAsync>
</template>
