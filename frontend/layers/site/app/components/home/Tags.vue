<script setup lang="ts">
import type { QrLook } from '#layers/core/shared/types/tags'

/** One code in the shapes an owner can choose for a collar. */
const { public: { siteUrl } } = useRuntimeConfig()
const { colors } = useQrColors()
const { t } = useI18n()
const looks = computed(() => ([
  ['cat', 0, { shape: 'cat', dots: 'heart', corners: 'round', pupils: 'heart' }],
  ['dog', 7, { shape: 'round', dots: 'soft', pupils: 'round', center: 'species' }],
  ['cat', 6, { shape: 'heart', dots: 'round', corners: 'round', pupils: 'round' }],
  ['dog', 4, { shape: 'bone', dots: 'square', corners: 'leaf', pupils: 'star', center: 'species' }],
  ['dog', 3, { shape: 'bracelet' }],
] as [string, number, Partial<QrLook>][]).map(([kind, color, look]) => ({ icon: kind, name: t(`home.sample.${kind}`), look: { ...DEFAULT_LOOK, ...colors.value[color], ...look } })))
</script>

<template>
  <section class="grid items-center gap-6 rounded-panel bg-well p-5 md:p-10 lg:grid-cols-[1fr_1.5fr] lg:gap-10">
    <div class="flex flex-col items-start gap-4">
      <h2 class="text-3xl md:text-4xl">
        {{ $t('home.tags.title') }}
      </h2>
      <p class="text-lg">
        {{ $t('home.tags.body') }}
      </p>
      <UiButton
        to="/app/pets/new"
        size="lg"
        icon="qr-code"
      >
        {{ $t('home.tags.start') }}
      </UiButton>
    </div>
    <div class="grid grid-cols-2 items-center gap-4 sm:grid-cols-4">
      <QrTag
        v-for="one in looks"
        :key="one.look.shape"
        :value="siteUrl"
        :look="one.look"
        :name="one.name"
        :icon="one.icon"
        class="w-full"
        :class="one.look.shape === 'bracelet' ? 'col-span-full' : 'max-h-48'"
      />
    </div>
  </section>
</template>
