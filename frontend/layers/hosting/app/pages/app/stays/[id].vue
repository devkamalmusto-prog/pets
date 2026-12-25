<script setup lang="ts">
import type { Stay } from '#layers/core/shared/types/hosting'

definePageMeta({ needs: 'pets.manage' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const localePath = useLocalePath()
const { day, syp } = useFormat()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => hostingApi.stay(id), { client: true, vital: true })
useLive().on('notice', () => void refresh())

const other = computed(() => row.value?.side === 'host' ? row.value.owner : row.value?.host ?? null)
const facts = computed(() => row.value
  ? [
      { label: t('stay.starts_on'), value: day(row.value.starts_on), icon: 'calendar-check' },
      { label: t('stay.ends_on'), value: day(row.value.ends_on), icon: 'calendar-days' },
      { label: t('stay.length'), value: t('stay.days', { n: row.value.days }, row.value.days), icon: 'moon' },
      { label: t('host.price'), value: row.value.price_per_day === null ? t('host.free') : syp(row.value.price_per_day), icon: 'banknote' },
      { label: t('stay.total'), value: row.value.total === null ? null : syp(row.value.total), icon: 'calculator' },
      { label: t('profile.area'), value: row.value.area, icon: 'map-pin' },
      { label: t('stay.phone'), value: other.value?.phone, icon: 'phone', ltr: true },
    ]
  : [])
const canCancel = computed(() => !!row.value?.side && ['open', 'asked', 'offered', 'accepted'].includes(row.value.status))

const answer = (stay: Stay, yes: boolean) => act({
  method: 'post',
  to: hostingApi.answer(stay.id),
  body: { approve: yes },
  ask: {
    title: t(yes ? 'stay.accept_ask' : 'stay.decline_ask', { name: stay.pet.name }),
    body: t(yes ? 'stay.accept_body' : 'stay.decline_body'),
    yes: t(yes ? 'stay.accept' : 'stay.decline'),
    icon: yes ? 'handshake' : 'circle-x',
    tone: yes ? 'mint' : 'red',
  },
  // An offer that was taken becomes the stay itself: its host, phone and guide are there.
}).then(done => done && (yes && stay.id !== id ? navigateTo(localePath(`/app/stays/${stay.id}`), { replace: true }) : refresh()))
const cancel = () => act({ method: 'post', to: hostingApi.cancel(id), ask: { title: t('stay.cancel_ask'), body: t('stay.cancel_body'), yes: t('stay.cancel'), icon: 'ban', tone: 'red' } }).then(done => done && refresh())
const giveBack = () => act({ method: 'post', to: hostingApi.giveBack(id), ask: { title: t('stay.return_ask', { name: row.value!.pet.name }), body: t('stay.return_body'), yes: t('stay.return'), icon: 'house-heart', tone: 'mint' } }).then(done => done && refresh())
usePageSeo(() => ({ title: row.value?.pet.name ?? t('nav.stays'), hidden: true }))
</script>

<template>
  <UiSheet
    :title="row ? $t('stay.of', { name: row.pet.name }) : $t('nav.stays')"
    :sub="row?.side ? undefined : $t('stay.call')"
    icon="house-heart"
    wide
    :back="row?.side ? '/app/stays' : '/hosts?tab=calls'"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <template v-if="row">
        <div class="flex flex-wrap items-center gap-3">
          <UiAvatar
            :media="row.pet.photo"
            :icon="row.pet.species.icon"
            :size="84"
            ring="mint"
          />
          <div class="min-w-40 flex-1">
            <UiLink
              :to="`/pets/${row.pet.slug}`"
              class="block text-xl font-bold hover:underline"
            >
              {{ row.pet.name }}
            </UiLink>
            <span class="text-mute">{{ row.pet.breed ?? row.pet.species.name }}</span>
          </div>
          <StayState :status="row.status" />
        </div>
        <p
          v-if="row.message"
          dir="auto"
          class="whitespace-pre-line rounded-2xl bg-page p-4 text-lg"
        >
          {{ row.message }}
        </p>
        <UiFacts :facts="facts" />
        <SocialPersonLine
          v-if="other"
          :name="other.name"
          :to="row.side === 'owner' ? `/hosts/${other.slug}` : `/people/${other.slug}`"
          :avatar="other.avatar"
          :sub="$t(row.side === 'owner' ? 'host.one' : 'stay.owner')"
          class="rounded-tile bg-page p-3.5"
        >
          <span class="ms-auto flex gap-1.5">
            <UiButton
              v-if="row.conversation_id"
              tone="soft"
              icon="message-circle"
              :to="`/chat/${row.conversation_id}`"
              :label="$t('social.message_to', { name: other.name })"
            />
            <UiButton
              v-if="other.phone"
              tone="soft"
              icon="phone"
              :to="`tel:${other.phone}`"
              :label="$t('common.call')"
            />
          </span>
        </SocialPersonLine>
        <div
          v-if="row.my_turn"
          class="flex flex-wrap gap-2 rounded-tile bg-mint-well p-3.5"
        >
          <p class="basis-full font-bold text-mint-ink">
            {{ $t(row.side === 'host' ? 'stay.turn_host' : 'stay.turn_owner') }}
          </p>
          <UiButton
            tone="mint"
            icon="handshake"
            @click="answer(row, true)"
          >
            {{ $t('stay.accept') }}
          </UiButton>
          <UiButton
            tone="line"
            icon="x"
            class="text-red"
            @click="answer(row, false)"
          >
            {{ $t('stay.decline') }}
          </UiButton>
        </div>
        <section v-if="row.side === 'owner' && ['open', 'settled'].includes(row.status)">
          <h2 class="mb-2 text-lg">
            {{ $t('stay.offers_title') }}
          </h2>
          <UiRows v-if="row.answers?.length">
            <UiRow
              v-for="one in row.answers"
              :key="one.id"
              :title="one.host?.name ?? ''"
              :sub="one.message"
              :when="one.price_per_day === null ? $t('host.free') : $t('host.per_day', { price: syp(one.price_per_day) })"
              :to="`/app/stays/${one.id}`"
            >
              <template #lead>
                <UiAvatar
                  :media="one.host?.avatar"
                  :name="one.host?.name"
                  :size="56"
                />
              </template>
              <template v-if="one.my_turn">
                <UiButton
                  tone="mint"
                  size="sm"
                  icon="handshake"
                  @click="answer(one, true)"
                >
                  {{ $t('stay.accept') }}
                </UiButton>
                <UiButton
                  tone="ghost"
                  size="sm"
                  icon="x"
                  :label="$t('stay.decline')"
                  @click="answer(one, false)"
                />
              </template>
              <StayState
                v-else
                :status="one.status"
              />
            </UiRow>
          </UiRows>
          <UiEmpty
            v-else
            icon="megaphone"
            :title="$t('stay.no_offers')"
            :body="$t('stay.no_offers_body')"
          />
        </section>
        <StayOfferForm
          v-if="!row.side && row.status === 'open'"
          :stay="row"
        />
        <RatingForm
          v-if="row.side === 'owner' && row.status === 'returned' && row.host"
          :to="hostingApi.rating(row.id)"
          :mine="row.rating ?? null"
          :name="row.host.name"
          @saved="refresh"
        />
        <div class="flex flex-wrap gap-2">
          <UiButton
            v-if="row.guide"
            icon="notebook-pen"
            :to="row.guide"
          >
            {{ $t('stay.guide') }}
          </UiButton>
          <UiButton
            v-if="row.side === 'owner' && row.status === 'accepted'"
            tone="mint"
            icon="house-heart"
            @click="giveBack"
          >
            {{ $t('stay.return') }}
          </UiButton>
          <UiButton
            v-if="canCancel && !row.my_turn"
            tone="line"
            icon="ban"
            class="text-red"
            @click="cancel"
          >
            {{ $t('stay.cancel') }}
          </UiButton>
        </div>
      </template>
    </UiAsync>
  </UiSheet>
</template>
