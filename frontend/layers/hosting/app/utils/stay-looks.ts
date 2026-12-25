import type { StayStatus } from '#layers/core/shared/types/hosting'

export const STAY_STATUS: Record<StayStatus, { icon: string, tone: 'soft' | 'mint' | 'amber' | 'red' }> = {
  open: { icon: 'megaphone', tone: 'amber' },
  asked: { icon: 'clock', tone: 'amber' },
  offered: { icon: 'hand-heart', tone: 'amber' },
  accepted: { icon: 'handshake', tone: 'mint' },
  declined: { icon: 'circle-x', tone: 'red' },
  cancelled: { icon: 'ban', tone: 'soft' },
  returned: { icon: 'house-heart', tone: 'mint' },
  settled: { icon: 'circle-check', tone: 'soft' },
}
