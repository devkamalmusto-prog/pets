import type { ManagedOrganization, ManagedVet } from '#layers/core/shared/types/directory'
import type { LostAlert } from '#layers/core/shared/types/pets'
import type { ExchangeRate, Payment } from '#layers/core/shared/types/billing'
import type { PrintOrder } from '#layers/core/shared/types/tags'
import type { AuditEntry, ManagedAccount, Overview, ReferenceList, ReferenceRow, Report } from '#layers/admin/shared/types/admin'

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
  lists: endpoint<ReferenceList[]>('admin/reference'),
  rows: (list: string) => endpoint<ReferenceRow[]>(`admin/reference/${list}`),
  addRow: (list: string) => endpoint<ReferenceRow>(`admin/reference/${list}`),
  row: (list: string, id: string) => endpoint<ReferenceRow>(`admin/reference/${list}/${id}`),
  restoreRow: (list: string, id: string) => endpoint<ReferenceRow>(`admin/reference/${list}/${id}/restore`),
  purgeRow: (list: string, id: string) => endpoint<null>(`admin/reference/${list}/${id}/purge`),
}
