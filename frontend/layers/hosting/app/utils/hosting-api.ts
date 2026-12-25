import type { Host, Stay } from '#layers/core/shared/types/hosting'
import type { Rating } from '#layers/core/shared/types/ratings'

/** Pets spending some days at someone's home. The public side is in openApi. */
export const hostingApi = {
  me: endpoint<Host | null>('hosting/me'),
  stays: endpoint<Stay[]>('hosting/stays'),
  ask: endpoint<Stay>('hosting/stays'),
  stay: (id: string) => endpoint<Stay>(`hosting/stays/${id}`),
  offer: (id: string) => endpoint<Stay>(`hosting/stays/${id}/offers`),
  answer: (id: string) => endpoint<Stay>(`hosting/stays/${id}/answer`),
  cancel: (id: string) => endpoint<Stay>(`hosting/stays/${id}/cancel`),
  giveBack: (id: string) => endpoint<Stay>(`hosting/stays/${id}/return`),
  rating: (id: string) => endpoint<Rating>(`hosting/stays/${id}/rating`),
}
