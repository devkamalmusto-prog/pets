<script setup lang="ts">
import type { Stay } from '#layers/core/shared/types/hosting'

/** One stay in a list. "open" is a call read by people who may answer it. */
const props = defineProps<{ stay: Stay, open?: boolean }>()
const { t } = useI18n()
const { date, join, syp } = useFormat()
const other = computed(() => props.stay.side === 'host' ? props.stay.owner : props.stay.host)
const sub = computed(() => join([
  props.open ? props.stay.area : other.value?.name ?? t('stay.no_host'),
  props.stay.price_per_day === null ? null : t('host.per_day', { price: syp(props.stay.price_per_day) }),
]))
</script>

<template>
  <UiRow
    :title="stay.pet.name"
    :sub="sub"
    :when="`${date(stay.starts_on, 'medium')} – ${date(stay.ends_on, 'medium')}`"
    :to="`/app/stays/${stay.id}`"
  >
    <template #lead>
      <UiAvatar
        :media="stay.pet.photo"
        :icon="stay.pet.species.icon"
        :size="56"
      />
    </template>
    <template #state>
      <UiTag
        v-if="stay.my_turn"
        tone="red"
        icon="bell-ring"
      >
        {{ $t('stay.your_turn') }}
      </UiTag>
      <StayState
        v-else-if="!open"
        :status="stay.status"
      />
      <UiTag
        v-if="stay.offers"
        tone="mint"
        icon="hand-heart"
      >
        {{ $t('stay.offers', { n: stay.offers }, stay.offers) }}
      </UiTag>
    </template>
    <slot />
  </UiRow>
</template>
