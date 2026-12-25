<script setup lang="ts">
/** Where to get the phone app. Shown once a version with a link is published in the admin area. */
const { downloads, picture } = useSetup()
const places = computed(() => Object.entries(downloads.value).map(([platform, link]) => ({ platform, link })))
</script>

<template>
  <section
    v-if="places.length"
    class="grid items-center gap-6 overflow-hidden rounded-panel bg-brand text-white md:grid-cols-[1.4fr_1fr]"
  >
    <div class="flex flex-col items-start gap-4 p-5 md:p-10">
      <h2 class="text-3xl md:text-4xl">
        {{ $t('home.app.title') }}
      </h2>
      <p class="text-lg text-white/90">
        {{ $t('home.app.body') }}
      </p>
      <div class="flex flex-wrap gap-2.5">
        <UiButton
          v-for="place in places"
          :key="place.platform"
          tone="mint"
          size="lg"
          icon="smartphone"
          :to="place.link"
        >
          {{ $t(`home.app.${place.platform}`) }}
        </UiButton>
      </div>
    </div>
    <img
      :src="picture('cat')"
      alt=""
      width="560"
      height="560"
      loading="lazy"
      class="hidden h-full max-h-80 w-full md:block"
    >
  </section>
</template>
