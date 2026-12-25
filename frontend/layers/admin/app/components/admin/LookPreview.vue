<script setup lang="ts">
import type { Look } from '#layers/core/shared/types/setup'

/** The colours on real parts, before they are saved, and a warning where words become hard to read. */
const props = defineProps<{ look: Look }>()

/** Words, and the ground they stand on. */
const PAIRS = [['white', 'brand'], ['ink', 'page'], ['mute', 'card'], ['brand', 'well'], ['deep', 'mint'], ['mint_ink', 'mint_well'], ['white', 'red'], ['red', 'red_well'], ['amber_ink', 'amber_well']] as const
const weak = computed(() => PAIRS.filter(([words, ground]) => contrast(String(props.look[words]), String(props.look[ground])) < 4.5))
</script>

<template>
  <div class="flex flex-col gap-4 rounded-panel bg-page p-4 md:p-5">
    <div
      inert
      class="flex flex-col gap-4"
    >
      <div class="flex items-center gap-3 rounded-tile bg-brand p-4 text-white">
        <UiIcon
          name="paw-print"
          :size="40"
        />
        <span><b class="block text-xl">{{ $t('home.sample.dog') }}</b>{{ $t('home.sample.dog_breed') }}</span>
      </div>
      <div class="flex flex-wrap gap-2">
        <UiButton icon="check">
          {{ $t('common.save') }}
        </UiButton>
        <UiButton
          tone="mint"
          icon="plus"
        >
          {{ $t('common.add') }}
        </UiButton>
        <UiButton
          tone="soft"
          icon="pencil"
        >
          {{ $t('common.edit') }}
        </UiButton>
        <UiButton
          tone="red"
          icon="trash-2"
        >
          {{ $t('common.delete') }}
        </UiButton>
      </div>
      <div class="flex flex-wrap gap-1.5">
        <UiTag>{{ $t('control.sample.plain') }}</UiTag>
        <UiTag
          tone="mint"
          icon="circle-check"
        >
          {{ $t('control.sample.good') }}
        </UiTag>
        <UiTag
          tone="amber"
          icon="clock"
        >
          {{ $t('control.sample.soon') }}
        </UiTag>
        <UiTag
          tone="red"
          icon="siren"
        >
          {{ $t('pet.status.lost') }}
        </UiTag>
      </div>
      <div class="rounded-tile bg-card p-4 line-inset">
        <b class="text-lg">{{ $t('control.sample.title') }}</b>
        <p class="text-mute">
          {{ $t('control.sample.body') }}
        </p>
      </div>
    </div>
    <p
      v-for="[words, ground] in weak"
      :key="words + ground"
      class="flex items-center gap-2 font-bold text-red"
    >
      <UiIcon name="triangle-alert" />
      {{ $t('control.weak', { words: $t(`control.field.${words}`), ground: $t(`control.field.${ground}`) }) }}
    </p>
  </div>
</template>
