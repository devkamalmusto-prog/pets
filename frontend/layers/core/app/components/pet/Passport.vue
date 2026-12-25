<script setup lang="ts">
import type { PetSummary } from '#layers/core/shared/types/pets'
import type { QrLook } from '#layers/core/shared/types/tags'

/** The identity card. The same card for the owner, the vet and whoever scans the tag. */
const { plain } = useQrColors()
const props = defineProps<{
  pet: PetSummary & { is_birth_estimated?: boolean }
  /** Address inside the QR code. Left out, the card shows no code. */
  code?: string
  /** The look the owner gave the code. */
  look?: QrLook | null
  facts?: { label: string, value: string | null | undefined, ltr?: boolean }[]
  heading?: 'h1' | 'h2'
  eager?: boolean
}>()
const { t } = useI18n()
const { age } = useFormat()

const lost = computed(() => props.pet.status === 'lost')
const known = computed(() => [
  { label: t('pet.age'), value: age(props.pet.birth_date, props.pet.is_birth_estimated) },
  ...(props.pet.gender ? [{ label: t('pet.gender'), value: t(`pet.${props.pet.gender}`) }] : []),
  ...(props.facts ?? []).filter(fact => fact.value),
].slice(0, 3) as { label: string, value: string, ltr?: boolean }[])
</script>

<template>
  <section
    class="relative grid grid-cols-[104px_minmax(0,1fr)] content-start gap-x-3.5 gap-y-3 overflow-hidden rounded-3xl p-3.5 text-white transition-colors md:grid-cols-[208px_minmax(0,1fr)_auto] md:gap-5.5 md:rounded-panel md:p-4.5"
    :class="lost ? 'bg-red-2' : 'bg-brand'"
    :aria-label="$t('pet.passport')"
  >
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
      <path
        d="M0 270C160 220 300 316 480 282S720 214 800 240V316H0Z"
        fill="#fff"
        fill-opacity=".07"
      />
    </svg>
    <PetPhoto
      :pet="pet"
      :eager="eager"
      full
      class="relative h-30 rounded-[18px] md:h-67 md:rounded-[20px]"
    />
    <div class="contents md:relative md:flex md:min-w-0 md:flex-col md:gap-3.5 md:pt-1">
      <div class="relative flex min-w-0 flex-col items-start gap-1.5 self-center md:gap-2 md:self-auto">
        <component
          :is="heading ?? 'h2'"
          class="max-w-full truncate text-[1.75rem] leading-tight md:text-[2.375rem]"
        >
          {{ pet.name }}
        </component>
        <p class="max-w-full truncate text-[0.9375rem] text-white/85 md:text-[1.0625rem]">
          {{ pet.breed ?? pet.species.name }}
        </p>
        <UiTag
          v-if="lost || pet.status !== 'active'"
          :tone="lost ? 'light' : 'soft'"
          :icon="PET_STATUS[pet.status].icon"
        >
          {{ $t(`pet.status.${pet.status}`) }}
        </UiTag>
        <UiTag
          v-else-if="pet.is_age_verified"
          tone="solid"
          icon="shield-check"
        >
          {{ $t('pet.vet_verified') }}
        </UiTag>
      </div>
      <dl class="relative col-span-full flex justify-between gap-3 px-1 md:px-0">
        <div
          v-for="fact in known"
          :key="fact.label"
          class="min-w-0"
        >
          <dt class="text-sm text-white/80">
            {{ fact.label }}
          </dt>
          <dd class="truncate text-[1.0625rem] font-bold tabular-nums">
            <bdi :dir="fact.ltr ? 'ltr' : undefined">{{ fact.value }}</bdi>
          </dd>
        </div>
      </dl>
      <div
        v-if="$slots.default"
        class="relative col-span-full mt-auto"
      >
        <slot />
      </div>
    </div>
    <div
      v-if="code"
      class="relative hidden flex-col justify-center gap-3 md:flex"
    >
      <div
        class="size-37 rounded-[20px] p-2"
        :style="{ background: (look ?? plain).paper }"
      >
        <QrTag
          bare
          :value="code"
          :look="look ?? plain"
          :name="pet.name"
          :icon="pet.species.icon"
          :photo="pet.photo"
          class="size-full"
        />
      </div>
      <p class="w-37 text-center text-sm leading-snug text-white/85">
        {{ $t('pet.scan_hint') }}
      </p>
    </div>
  </section>
</template>
