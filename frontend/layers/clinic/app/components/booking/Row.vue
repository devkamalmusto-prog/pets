<script setup lang="ts">
import type { Booking } from '#layers/core/shared/types/clinic'

/** A booking in a list. The desk sees who comes, the client sees where to go. */
const props = defineProps<{ booking: Booking, to: string, desk?: boolean, /** The day is known already, so only the hour shows. */ hour?: boolean }>()
const { time, clock } = useFormat()
const { t } = useI18n()
const who = computed(() => props.booking.pet?.name ?? props.booking.guest?.pet ?? props.booking.guest?.name ?? '')
const title = computed(() => props.desk ? who.value : props.booking.practice?.name ?? props.booking.title)
const sub = computed(() => (props.desk
  ? [props.booking.title, props.booking.client?.name ?? props.booking.guest?.name, props.booking.doctor && t('directory.doctor', { name: props.booking.doctor.person.name })]
  : [props.booking.title, who.value]).filter(Boolean).join(' · '))
</script>

<template>
  <UiRow
    :title="title"
    :sub="sub"
    :when="hour ? clock(booking.starts_at) : time(booking.starts_at)"
    :to="to"
  >
    <template #lead>
      <UiAvatar
        v-if="desk && booking.pet"
        :media="booking.pet.photo"
        :icon="booking.pet.species.icon"
        :size="56"
      />
      <UiAvatar
        v-else-if="!desk && booking.practice?.picture"
        :media="booking.practice.picture"
        :size="56"
      />
      <UiWell
        v-else
        :icon="booking.icon"
      />
    </template>
    <template #state>
      <BookingState :status="booking.status" />
    </template>
    <slot />
  </UiRow>
</template>
