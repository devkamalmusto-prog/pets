<script setup lang="ts">
import type { Booking, BookingStatus } from '#layers/core/shared/types/clinic'

/** What the desk may do next with a booking. A refusal can carry a word to the client. */
const props = defineProps<{ booking: Booking, small?: boolean }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const act = useAct()
const BAD: BookingStatus[] = ['declined', 'cancelled', 'missed']
const steps = computed(() => props.small ? props.booking.next.filter(next => !BAD.includes(next)) : props.booking.next)

const take = (status: BookingStatus) => act({
  method: 'post',
  to: deskApi.step(props.booking.practice_id, props.booking.id),
  body: { status },
  ask: {
    title: t(`booking.do_ask.${status}`),
    body: [props.booking.pet?.name ?? props.booking.guest?.name, props.booking.title].filter(Boolean).join(' · '),
    yes: t(`booking.do.${status}`),
    icon: BOOKING_STATUS[status].icon,
    tone: BAD.includes(status) ? 'red' : 'mint',
  },
}).then(done => done && emit('changed'))
</script>

<template>
  <UiButton
    v-for="status in steps"
    :key="status"
    :size="small ? 'sm' : 'md'"
    :tone="BAD.includes(status) ? 'line' : 'mint'"
    :class="{ 'text-red': BAD.includes(status) }"
    :icon="BOOKING_STATUS[status].icon"
    @click="take(status)"
  >
    {{ $t(`booking.do.${status}`) }}
  </UiButton>
</template>
