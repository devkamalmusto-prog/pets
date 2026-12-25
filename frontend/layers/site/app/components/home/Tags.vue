<script setup lang="ts">
import type { QrLook } from '#layers/core/shared/types/tags'

/** One code in the shapes an owner can choose for a collar. */
const { public: { siteUrl } } = useRuntimeConfig()
const { colors } = useQrColors()
const looks = computed(() => [
  { icon: 'cat', name: 'cat', look: { shape: 'bone', dots: 'round', corners: 'round', center: 'paw', ...colors.value[0]! } },
  { icon: 'dog', name: 'dog', look: { shape: 'round', dots: 'soft', corners: 'soft', center: 'species', ...colors.value[1]! } },
  { icon: 'cat', name: 'cat', look: { shape: 'heart', dots: 'round', corners: 'round', center: 'paw', ...colors.value[2]! } },
  { icon: 'dog', name: 'dog', look: { shape: 'house', dots: 'square', corners: 'square', center: 'species', ...colors.value[4]! } },
] as { icon: string, name: string, look: Omit<QrLook, 'caption'> }[])
const band = computed(() => ({ shape: 'bracelet', dots: 'round', corners: 'soft', center: 'paw', ...colors.value[3]!, caption: null }) as QrLook)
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
        :look="{ ...one.look, caption: null }"
        :name="$t(`home.sample.${one.name}`)"
        :icon="one.icon"
        class="max-h-48 w-full"
      />
      <QrTag
        :value="siteUrl"
        :look="band"
        :name="$t('home.sample.dog')"
        icon="dog"
        class="col-span-full w-full"
      />
    </div>
  </section>
</template>
