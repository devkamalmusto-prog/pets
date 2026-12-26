import type { Media } from '#layers/core/shared/types/api'
import type { Account, Person } from '#layers/core/shared/types/people'
import type { PetSummary } from '#layers/core/shared/types/pets'

export interface Overview {
  totals: Record<'users' | 'pets' | 'organizations' | 'vets' | 'posts' | 'bookings' | 'stays' | 'conversations', number>
  waiting: Record<'waiting_organizations' | 'waiting_vets' | 'open_reports' | 'active_alerts' | 'waiting_payments' | 'open_orders', number>
  growth: { day: string, users: number, pets: number }[]
  by_governorate: { name: string, total: number }[]
}

export interface Report {
  id: string
  type: 'post' | 'comment' | 'message' | 'user'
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
  | 'color' | 'link' | 'place' | 'picture' | 'order'

/** The API describes each field, so one form edits every list and every group of settings. */
export interface ReferenceField { name: string, type: FieldType, required: boolean, options?: string, choices?: string[], between?: [number, number], default?: unknown }
export interface ReferenceList { key: string, label: string, parent: string | null, fields: ReferenceField[] }
export interface ReferenceRow { id: string, label: string, above?: string | null, deleted_at: string | null, pictures?: Record<string, Media>, [field: string]: unknown }

export type ManagedAccount = Account

/** Any pet of the platform, with who keeps it. */
export interface ManagedPet extends PetSummary { owner: Person, is_public: boolean, created_at: string, deleted_at: string | null }
