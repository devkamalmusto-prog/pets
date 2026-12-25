<script setup lang="ts">
import type { Site } from '#layers/core/shared/types/content'

const props = defineProps<{ title: string, sub: string, totals?: Site['totals'] }>()
const { number } = useFormat()
const { picture } = useSetup()
const localePath = useLocalePath()
const term = ref('')
const search = () => navigateTo({ path: localePath('/search'), query: term.value ? { q: term.value } : {} })

/** Real totals only. A number that is still zero is not shown. */
const totals = computed(() => ([['pets', 'paw-print'], ['vets', 'stethoscope'], ['organizations', 'hospital'], ['reunited', 'heart-handshake']] as const)
  .map(([key, icon]) => ({ key, icon, count: props.totals?.[key] ?? 0 })).filter(total => total.count > 0))
</script>

<template>
  <section class="relative overflow-hidden rounded-panel bg-brand text-white">
    <svg
      class="pointer-events-none absolute inset-0 size-full"
      viewBox="0 0 800 316"
      preserveAspectRatio="none"
      aria-hidden="true"
    >
      <path
        d="M0 214C130 150 250 286 420 236S690 120 800 176V316H0Z"
        fill="#fff"
        fill-opacity=".07"
      />
    </svg>
    <div class="relative grid items-center gap-5 p-5 md:grid-cols-[1.15fr_1fr] md:gap-10 md:p-12">
      <div class="flex min-w-0 flex-col gap-4 md:gap-6">
        <h1 class="text-4xl md:text-6xl">
          {{ title }}
        </h1>
        <p class="max-w-xl text-lg text-white/90 md:text-xl">
          {{ sub }}
        </p>
        <form
          role="search"
          class="flex min-w-0 items-center gap-2 rounded-[20px] bg-white p-2 text-mute"
          @submit.prevent="search"
        >
          <UiIcon
            name="search"
            :size="28"
            class="ms-2"
          />
          <input
            v-model="term"
            type="search"
            :placeholder="$t('home.search')"
            :aria-label="$t('home.search')"
            class="h-12 min-w-0 flex-1 bg-transparent text-ink outline-none"
          >
          <UiButton type="submit">
            {{ $t('common.search') }}
          </UiButton>
        </form>
        <div class="flex flex-wrap gap-2.5">
          <UiButton
            to="/app/pets/new"
            tone="mint"
            size="lg"
            icon="plus"
          >
            {{ $t('home.start') }}
          </UiButton>
          <UiButton
            to="/lost"
            tone="light"
            size="lg"
            icon="siren"
            class="text-red"
          >
            {{ $t('home.lost') }}
          </UiButton>
        </div>
      </div>
      <img
        :src="picture('dog')"
        :alt="$t('home.dog_alt')"
        width="560"
        height="560"
        fetchpriority="high"
        class="aspect-[4/3] w-full rounded-tile object-top md:aspect-square md:max-h-[440px]"
      >
    </div>
    <dl
      v-if="totals.length"
      class="relative grid auto-cols-fr grid-flow-col gap-px bg-white/15"
    >
      <div
        v-for="total in totals"
        :key="total.key"
        class="flex flex-col items-center justify-center gap-x-3 gap-y-1 bg-brand px-2 py-4 text-center md:flex-row md:text-start"
      >
        <UiIcon
          :name="total.icon"
          :size="36"
          class="text-mint"
        />
        <div>
          <dd class="text-2xl font-extrabold tabular-nums">
            {{ number(total.count) }}
          </dd>
          <dt class="text-sm text-white/85">
            {{ $t(`home.totals.${total.key}`) }}
          </dt>
        </div>
      </div>
    </dl>
  </section>
</template>
