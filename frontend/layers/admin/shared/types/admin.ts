import type { Account, Person } from '#layers/core/shared/types/people'

export interface Overview {
  totals: Record<'users' | 'pets' | 'organizations' | 'vets' | 'posts', number>
  waiting: Record<'waiting_organizations' | 'waiting_vets' | 'open_reports' | 'active_alerts' | 'waiting_payments' | 'open_orders', number>
  growth: { day: string, users: number, pets: number }[]
  by_governorate: { name: string, total: number }[]
}

export interface Report {
  id: string
  type: 'post' | 'comment'
  reason: 'spam' | 'abuse' | 'cruelty' | 'sale' | 'other'
  note: string | null
  status: 'open' | 'removed' | 'dismissed'
  text: string | null
  reporter: Person
  created_at: string
}

export interface AuditEntry {
  id: string
  action: string
  subject_type: string
  subject_id: string | null
  changes: Record<string, unknown> | null
  ip: string | null
  created_at: string
  actor: string | null
}

export type FieldType = 'text' | 'translated' | 'translated_long' | 'number' | 'toggle' | 'money' | 'date' | 'icon' | 'pin' | 'choice' | 'choices' | 'reference'

/** The API describes each managed list, so one screen edits them all. */
export interface ReferenceField { name: string, type: FieldType, required: boolean, options?: string, choices?: string[] }
export interface ReferenceList { key: string, label: string, parent: string | null, fields: ReferenceField[] }
export interface ReferenceRow { id: string, label: string, deleted_at: string | null, [field: string]: unknown }

export type ManagedAccount = Account
