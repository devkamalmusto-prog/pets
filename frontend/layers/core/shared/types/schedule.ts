import type { Doctor, PetSummary, RecordKind } from './pets'

export interface Appointment {
  id: string
  pet_id: string
  kind: RecordKind
  icon: string
  title: string
  starts_at: string
  days_left: number
  status: 'scheduled' | 'done' | 'cancelled'
  notes: string | null
  /** Name of the vet who booked it. Null when the owner did. */
  by_vet: string | null
  doctor: Doctor | null
  record_id: string | null
  pet?: PetSummary
}

export interface Medicine {
  id: string
  pet_id: string
  name: string
  dose: string | null
  times_per_day: number
  doses_today: number
  starts_on: string
  ends_on: string | null
  instructions: string | null
  is_current: boolean
  stopped_at: string | null
  by_vet: string | null
  pet?: PetSummary
}

export interface Agenda { appointments: Appointment[], medicines: Medicine[] }
