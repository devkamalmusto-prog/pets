import type { Option } from '#layers/core/shared/types/api'
import type { ManagedOrganization, ManagedVet } from '#layers/core/shared/types/directory'
import type { LostAlert } from '#layers/core/shared/types/pets'
import type { ExchangeRate, Payment } from '#layers/core/shared/types/billing'
import type { Rating } from '#layers/core/shared/types/ratings'
import type { PrintOrder } from '#layers/core/shared/types/tags'
import type { Broadcast, ChannelKey, ChannelValues, Messaging, NotificationKind } from '#layers/admin/shared/types/messaging'
import type { AuditEntry, ManagedAccount, ManagedPet, Overview, ReferenceList, ReferenceRow, Report } from '#layers/admin/shared/types/admin'

/** What the platform's team does. Each part asks the API for its own permission. */
export const adminApi = {
  overview: endpoint<Overview>('admin/overview'),
  organizations: endpoint<ManagedOrganization[]>('admin/reviews/organizations'),
  vets: endpoint<ManagedVet[]>('admin/reviews/vets'),
  review: (kind: 'organizations' | 'vets', id: string) => endpoint<null>(`admin/reviews/${kind}/${id}`),
  waitingRow: (kind: 'organizations' | 'vets', id: string) => endpoint<ManagedOrganization | ManagedVet>(`admin/reviews/${kind}/${id}`),
  payments: endpoint<Payment[]>('admin/payments'),
  payment: (id: string) => endpoint<Payment>(`admin/payments/${id}`),
  rates: endpoint<ExchangeRate[]>('admin/rates'),
  setRate: endpoint<ExchangeRate>('admin/rates'),
  orders: endpoint<PrintOrder[]>('admin/print-orders'),
  order: (id: string) => endpoint<PrintOrder>(`admin/print-orders/${id}`),
  reports: endpoint<Report[]>('admin/reports'),
  report: (id: string) => endpoint<null>(`admin/reports/${id}`),
  alerts: endpoint<LostAlert[]>('admin/alerts'),
  audit: endpoint<AuditEntry[]>('admin/audit'),
  users: endpoint<ManagedAccount[]>('admin/users'),
  user: (id: string) => endpoint<ManagedAccount>(`admin/users/${id}`),
  restoreUser: (id: string) => endpoint<ManagedAccount>(`admin/users/${id}/restore`),
  pets: endpoint<ManagedPet[]>('admin/pets'),
  pet: (id: string) => endpoint<null>(`admin/pets/${id}`),
  restorePet: (id: string) => endpoint<null>(`admin/pets/${id}/restore`),
  ratings: endpoint<Rating[]>('admin/ratings'),
  rating: (id: string) => endpoint<null>(`admin/ratings/${id}`),
  restoreRating: (id: string) => endpoint<null>(`admin/ratings/${id}/restore`),
  messaging: endpoint<Messaging>('admin/messaging'),
  channel: (channel: ChannelKey) => endpoint<ChannelValues>(`admin/messaging/${channel}`),
  testChannel: (channel: ChannelKey) => endpoint<null>(`admin/messaging/${channel}/test`),
  kinds: endpoint<NotificationKind[]>('admin/notification-kinds'),
  kind: endpoint<null>('admin/notification-kinds'),
  broadcasts: endpoint<Broadcast[]>('admin/broadcasts'),
  audience: endpoint<{ people: number, roles: Option[] }>('admin/broadcasts/audience'),
  lists: endpoint<ReferenceList[]>('admin/reference'),
  rows: (list: string) => endpoint<ReferenceRow[]>(`admin/reference/${list}`),
  addRow: (list: string) => endpoint<ReferenceRow>(`admin/reference/${list}`),
  row: (list: string, id: string) => endpoint<ReferenceRow>(`admin/reference/${list}/${id}`),
  restoreRow: (list: string, id: string) => endpoint<ReferenceRow>(`admin/reference/${list}/${id}/restore`),
  purgeRow: (list: string, id: string) => endpoint<null>(`admin/reference/${list}/${id}/purge`),
}
