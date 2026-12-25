<script setup lang="ts">
import type { Offer } from '#layers/core/shared/types/clinic'

definePageMeta({ needs: 'account' })
const { type, slug } = useRoute().params as { type: string, slug: string }
const pet = String(useRoute().query.pet ?? '')
const { t } = useI18n()
const { day, clock, syp, area } = useFormat()
const localePath = useLocalePath()
const place = useQuery(() => bookingApi.place(type, slug), { client: true })
const pets = useQuery(() => ownerPets, { client: true, query: () => ({ per_page: 50 }) })

const STEPS = [['what', 'list-checks'], ['when', 'calendar-clock'], ['who', 'paw-print']] as const
const step = ref(0)
const steps = computed(() => STEPS.map(([key, icon]) => ({ icon, label: t(`booking.step.${key}`) })))
const form = useForm({
  to: () => bookingApi.book,
  initial: () => ({ practice_id: '', offer_id: null as string | null, vet_profile_id: null as string | null, starts_at: null as string | null, pet_id: pet || null, shares_file: true, notes: '' }),
  required: ['starts_at', 'pet_id'],
})
const { values } = form
watch(place.data, now => now && (values.practice_id = now.id), { immediate: true })
watch(pets.data, now => now?.length === 1 && !values.pet_id && form.change('pet_id', now[0]!.id), { immediate: true })

const price = (offer: Offer) => [t('booking.minutes', { n: offer.minutes }, offer.minutes), offer.price_syp === null ? null : syp(offer.price_syp)].filter(Boolean).join(' · ')
const doctors = computed(() => (place.data.value?.doctors ?? []).map(one => ({ value: one.id, label: one.person.name, icon: 'stethoscope', media: one.person.avatar })))
const petChoices = computed(() => (pets.data.value ?? []).map(one => ({ value: one.id, label: one.name, icon: one.species.icon, media: one.photo })))
const ready = computed(() => [!place.data.value?.offers.length || !!values.offer_id, !!values.starts_at, form.ready.value][step.value]!)
const back = computed(() => place.data.value?.link ?? `/${type === 'vets' ? 'vets' : 'directory'}/${slug}`)

async function next() {
  if (step.value < 2) return void step.value++
  const answer = await form.submit({
    title: t('booking.ask', { name: place.data.value!.name }),
    body: `${day(values.starts_at!)} · ${clock(values.starts_at!)}`,
    yes: t('booking.yes'),
    icon: 'calendar-check',
  })
  if (answer) return void await navigateTo(localePath(`/app/bookings/${answer.data.id}`))
  // Someone else took the time a moment ago: back to the free ones.
  if (form.status('starts_at').state === 'bad') step.value = 1
}
usePageSeo(() => ({ title: t('booking.book'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="place.loading.value || pets.loading.value"
    :error="place.error.value ?? pets.error.value"
    :empty="!place.data.value"
    icon="calendar-days"
    :title="$t('booking.closed')"
    :body="$t('booking.closed_body')"
    @retry="place.refresh"
  >
    <template #empty>
      <UiButton
        :to="back"
        tone="soft"
        icon="arrow-left"
        class="rtl:[&_svg]:-scale-x-100"
      >
        {{ $t('common.back') }}
      </UiButton>
    </template>
    <UiSheet
      v-if="place.data.value"
      :title="place.data.value.name"
      :sub="area(place.data.value.address) || $t('booking.book')"
      :icon="place.data.value.icon"
      wide
      :back="back"
    >
      <UiSteps
        :steps="steps"
        :at="step"
      />
      <p
        v-if="place.data.value.note"
        class="flex items-center gap-3 rounded-2xl bg-amber-well p-3 font-bold text-amber-ink"
      >
        <UiIcon
          name="megaphone"
          :size="28"
        />
        {{ place.data.value.note }}
      </p>
      <UiForm
        :form="form"
        @submit="next"
      >
        <template v-if="step === 0">
          <ul
            v-if="place.data.value.offers.length"
            class="grid gap-2 md:grid-cols-2"
          >
            <li
              v-for="offer in place.data.value.offers"
              :key="offer.id"
            >
              <button
                type="button"
                :aria-pressed="values.offer_id === offer.id"
                class="flex w-full items-center gap-3 rounded-tile bg-page p-3 text-start hover:bg-well aria-pressed:bg-well aria-pressed:shadow-[inset_0_0_0_2px_var(--color-brand)]"
                @click="form.change('offer_id', offer.id)"
              >
                <UiWell
                  :icon="offer.icon"
                  :size="56"
                />
                <span class="min-w-0 flex-1">
                  <b class="block text-[1.0625rem]">{{ offer.name }}</b>
                  <small class="text-[0.9375rem] text-mute">{{ price(offer) }}</small>
                </span>
                <UiIcon
                  v-if="values.offer_id === offer.id"
                  name="circle-check"
                  :size="28"
                  class="text-mint-ink"
                />
              </button>
            </li>
          </ul>
          <UiChoice
            v-if="doctors.length > 1"
            name="vet_profile_id"
            :columns="3"
            :wide="6"
            :label="$t('booking.any_doctor')"
            :choices="doctors"
          />
        </template>
        <BookingTimes
          v-else-if="step === 1"
          :model-value="values.starts_at"
          :practice="place.data.value.id"
          :offer="values.offer_id"
          :doctor="values.vet_profile_id"
          :days-ahead="place.data.value.days_ahead"
          @update:model-value="form.change('starts_at', $event)"
        />
        <template v-else>
          <UiChoice
            v-if="petChoices.length"
            name="pet_id"
            :columns="3"
            :wide="6"
            :label="$t('booking.which_pet')"
            :choices="petChoices"
          />
          <UiEmpty
            v-else
            icon="paw-print"
            :title="$t('booking.no_pets')"
          >
            <UiButton
              to="/app/pets/new"
              icon="plus"
            >
              {{ $t('nav.add') }}
            </UiButton>
          </UiEmpty>
          <UiToggle
            name="shares_file"
            icon="folder-open"
            :label="$t('booking.share')"
            :hint="$t('booking.share_hint')"
          />
          <UiArea
            name="notes"
            :rows="3"
            :length="500"
            :label="$t('booking.notes')"
            :placeholder="$t('booking.notes_hint')"
          />
        </template>
        <UiActions
          :back="step > 0"
          :icon="step === 2 ? 'calendar-check' : undefined"
          :ready="ready"
          :label="$t(step === 2 ? 'booking.send' : 'common.next')"
          @back="step--"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
