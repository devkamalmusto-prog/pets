<script setup lang="ts">
import type { PetSummary } from '#layers/core/shared/types/pets'

/** A sample card to play with: another animal, and what a scan shows when it is lost. */
const { t } = useI18n()
const { public: { siteUrl } } = useRuntimeConfig()
const kind = ref<'dog' | 'cat'>('dog')
const lost = ref(false)

const { picture: pictureOf } = useSetup()
const picture = (name: 'dog' | 'cat') => ({ id: name, url: pictureOf(name), thumb_url: null, mime: 'image/webp', width: 560, height: 560, name: null })
const sample = computed<PetSummary>(() => ({
  id: kind.value,
  slug: kind.value,
  name: t(`home.sample.${kind.value}`),
  species: { id: kind.value, name: t(`home.sample.${kind.value}_kind`), icon: kind.value },
  breed: t(`home.sample.${kind.value}_breed`),
  gender: kind.value === 'dog' ? 'male' : 'female',
  birth_date: kind.value === 'dog' ? '2023-03-14' : '2025-02-02',
  is_age_verified: true,
  photo: picture(kind.value),
  status: lost.value ? 'lost' : 'active',
  seeks_mate: false,
}))
const points = ['identity', 'health', 'family', 'lost'] as const
const ICONS = { identity: 'qr-code', health: 'syringe', family: 'git-fork', lost: 'siren' }
</script>

<template>
  <section class="grid items-center gap-6 md:grid-cols-[1fr_1.35fr] md:gap-10">
    <div class="flex flex-col gap-4">
      <h2 class="text-3xl md:text-4xl">
        {{ $t('home.card.title') }}
      </h2>
      <ul class="grid gap-3">
        <li
          v-for="point in points"
          :key="point"
          class="flex items-center gap-3.5"
        >
          <UiWell
            :icon="ICONS[point]"
            :size="56"
          />
          <span><b class="block text-lg leading-snug">{{ $t(`home.card.${point}`) }}</b><span class="text-mute">{{ $t(`home.card.${point}_body`) }}</span></span>
        </li>
      </ul>
    </div>
    <div class="flex flex-col gap-3">
      <PetPassport
        :pet="sample"
        :code="siteUrl"
      >
        <PetStrip
          v-if="lost"
          icon="phone"
          :title="$t('home.sample.lost')"
          :sub="$t('home.sample.lost_sub')"
        />
        <PetStrip
          v-else
          icon="syringe"
          :title="$t('home.sample.next')"
          :sub="$t('home.sample.next_sub')"
        />
      </PetPassport>
      <div class="grid grid-cols-3 gap-2.5">
        <UiButton
          v-for="one in (['dog', 'cat'] as const)"
          :key="one"
          :icon="one"
          :tone="kind === one ? 'brand' : 'line'"
          :aria-pressed="kind === one"
          @click="kind = one"
        >
          {{ $t(`home.sample.${one}_kind`) }}
        </UiButton>
        <UiButton
          icon="siren"
          :tone="lost ? 'red' : 'line'"
          :aria-pressed="lost"
          @click="lost = !lost"
        >
          {{ $t('pet.status.lost') }}
        </UiButton>
      </div>
      <p class="text-center text-sm text-mute">
        {{ $t('home.sample.note') }}
      </p>
    </div>
  </section>
</template>
