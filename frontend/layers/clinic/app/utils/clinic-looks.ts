import type { BillState, BookingStatus, PayMethod } from '#layers/core/shared/types/clinic'

type Tone = 'soft' | 'mint' | 'amber' | 'red'
interface Look { icon: string, tone: Tone }

export const BOOKING_STATUS: Record<BookingStatus, Look> = {
  requested: { icon: 'clock', tone: 'amber' },
  confirmed: { icon: 'calendar-check', tone: 'mint' },
  arrived: { icon: 'map-pinned', tone: 'soft' },
  done: { icon: 'circle-check', tone: 'mint' },
  declined: { icon: 'circle-x', tone: 'red' },
  cancelled: { icon: 'ban', tone: 'soft' },
  missed: { icon: 'user-minus', tone: 'red' },
}

export const BILL_STATE: Record<BillState, Look> = {
  due: { icon: 'clock', tone: 'amber' },
  part: { icon: 'hand-coins', tone: 'amber' },
  paid: { icon: 'circle-check', tone: 'mint' },
  void: { icon: 'ban', tone: 'soft' },
}

export const PAY_METHODS: Record<PayMethod, string> = { cash: 'banknote', transfer: 'arrow-left-right', card: 'credit-card' }
