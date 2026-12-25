<script setup lang="ts">
/** A prescription, as the pharmacy and the keeper read it. Whoever holds its code can open it. */
const code = String(useRoute().params.code)
const { t } = useI18n()
const { age, date, weight } = useFormat()
const { plain } = useQrColors()
const share = useShare()
const { data: rx, loading, error, refresh } = useQuery(() => openApi.prescription(code), { vital: true })
const facts = computed(() => rx.value
  ? [
      { label: t('rx.pet'), value: [rx.value.pet.name, rx.value.pet.breed ?? rx.value.pet.species.name].join(' · '), icon: rx.value.pet.species.icon },
      { label: t('pet.age'), value: age(rx.value.pet.birth_date), icon: 'cake' },
      { label: t('pet.weight'), value: rx.value.pet.weight ? weight(rx.value.pet.weight) : null, icon: 'weight' },
      { label: t('record.on'), value: date(rx.value.recorded_on), icon: 'calendar-days' },
    ]
  : [])
const print = () => window.print()
usePageSeo(() => ({ title: t('rx.title'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <article
      v-if="rx"
      class="mx-auto flex w-full max-w-3xl flex-col gap-5 rounded-panel bg-card p-5 line-inset md:p-8 print:max-w-none print:p-0 print:shadow-none"
    >
      <header class="flex flex-wrap items-center gap-4 border-b-4 border-brand pb-5">
        <UiAvatar
          v-if="rx.doctor.logo ?? rx.doctor.photo"
          :media="rx.doctor.logo ?? rx.doctor.photo"
          :size="84"
        />
        <UiWell
          v-else
          icon="stethoscope"
          :size="84"
        />
        <div class="min-w-48 flex-1">
          <h1 class="text-2xl md:text-3xl">
            {{ $t('directory.doctor', { name: rx.doctor.name }) }}
          </h1>
          <p class="text-mute">
            {{ [rx.doctor.specialty ?? $t('directory.vet'), rx.doctor.clinic, rx.doctor.area].filter(Boolean).join(' · ') }}
          </p>
          <p
            v-if="rx.doctor.license_number"
            class="text-sm text-mute"
          >
            {{ $t('rx.license') }} <bdi dir="ltr">{{ rx.doctor.license_number }}</bdi>
          </p>
        </div>
        <div class="text-center">
          <QrTag
            bare
            :value="rx.url"
            :look="plain"
            :name="$t('rx.title')"
            class="size-28"
          />
          <small
            class="font-bold tabular-nums"
            dir="ltr"
          >{{ rx.code }}</small>
        </div>
      </header>
      <UiFacts :facts="facts" />
      <section
        v-if="rx.diagnosis || rx.visit_reason"
        class="rounded-tile bg-page p-4"
      >
        <h2 class="flex items-center gap-2 text-lg">
          <UiIcon
            name="clipboard-check"
            :size="28"
            class="text-brand"
          />{{ $t('rx.what') }}
        </h2>
        <p
          class="mt-1.5 whitespace-pre-line text-[1.0625rem]"
          dir="auto"
        >
          {{ rx.diagnosis ?? rx.visit_reason }}
        </p>
      </section>
      <section v-if="rx.medicines.length">
        <h2 class="mb-3 flex items-center gap-2 text-lg">
          <UiIcon
            name="pill"
            :size="28"
            class="text-brand"
          />{{ $t('record.medicines') }}
        </h2>
        <RecordMedicines :medicines="rx.medicines" />
      </section>
      <section
        v-if="rx.advice"
        class="rounded-tile bg-mint-well p-4"
      >
        <h2 class="flex items-center gap-2 text-lg text-mint-ink">
          <UiIcon
            name="house-heart"
            :size="28"
          />{{ $t('record.advice') }}
        </h2>
        <p
          class="mt-1.5 whitespace-pre-line text-[1.0625rem]"
          dir="auto"
        >
          {{ rx.advice }}
        </p>
      </section>
      <p
        v-if="rx.next_due_on"
        class="flex items-center gap-2 text-lg font-bold"
      >
        <UiIcon
          name="calendar-clock"
          :size="28"
          class="text-brand"
        />{{ $t('rx.next', { date: date(rx.next_due_on) }) }}
      </p>
      <UiTag
        v-if="rx.sealed"
        tone="mint"
        icon="shield-check"
        class="self-start"
      >
        {{ $t('record.sealed_long') }}
      </UiTag>
      <footer class="no-print flex flex-wrap gap-2">
        <UiButton
          icon="printer"
          @click="print"
        >
          {{ $t('common.print') }}
        </UiButton>
        <UiButton
          tone="soft"
          icon="share-2"
          @click="share($t('rx.title'), rx.url)"
        >
          {{ $t('common.share') }}
        </UiButton>
        <UiButton
          v-if="rx.doctor.phone"
          tone="soft"
          icon="phone"
          :to="`tel:${rx.doctor.phone}`"
        >
          {{ $t('common.call') }}
        </UiButton>
        <SocialMessageButton
          v-if="rx.doctor.person_id"
          :person-id="rx.doctor.person_id"
          :name="$t('directory.doctor', { name: rx.doctor.name })"
        />
        <UiButton
          v-if="rx.doctor.slug"
          tone="line"
          icon="id-card"
          :to="`/vets/${rx.doctor.slug}`"
        >
          {{ $t('directory.open') }}
        </UiButton>
      </footer>
    </article>
  </UiAsync>
</template>
