import type { Address, Media, Named } from './api'
import type { WorkAbility, WorkingHours } from './directory'
import type { Person } from './people'
import type { MedicalRecord, PetSummary, RecordKind } from './pets'
import type { Rating, Stars } from './ratings'

export type BookingStatus = 'requested' | 'confirmed' | 'arrived' | 'done' | 'declined' | 'cancelled' | 'missed'
export type BillState = 'due' | 'part' | 'paid' | 'void'
export type PayMethod = 'cash' | 'transfer' | 'card'

/** The place that takes bookings: one clinic or one vet. */
export interface Practice extends Named {
  type: 'organization' | 'vet'
  profile_id: string
  link: string
  icon: string
  picture: Media | null
  phone: string | null
  address: Address | null
  rating: Stars | null
  is_open: boolean
  confirms_itself: boolean
  days_ahead: number
  note: string | null
}

export interface Offer extends Named {
  kind: RecordKind
  icon: string
  minutes: number
  price_syp: number | null
  is_active: boolean
  deleted_at?: string
}

export interface DoctorChoice { id: string, slug: string, person: Person, specialty: string | null }

export interface OpenPractice extends Practice { offers: Offer[], doctors: DoctorChoice[] }

/** One desk in the list of the places a person works at. */
export interface DeskSummary extends Practice { abilities: WorkAbility[], waiting: number }

export interface Desk extends Practice {
  hours: WorkingHours
  days_off: string[]
  slot_minutes: number
  capacity: number
  notice_hours: number
  abilities: WorkAbility[]
  doctors: DoctorChoice[]
}

export interface BillLine { title: string, quantity: number, price: number }

export interface Bill {
  id: string
  number: string
  practice_id: string
  practice?: Practice
  booking_id: string | null
  pet?: PetSummary | null
  client_name: string
  lines: BillLine[]
  discount: number
  total: number
  paid: number
  state: BillState
  issued_on: string
  notes: string | null
  receipts?: { id: string, amount: number, method: PayMethod, received_on: string }[]
}

export interface Booking {
  id: string
  practice?: Practice
  practice_id: string
  offer_id: string | null
  doctor: DoctorChoice | null
  pet: PetSummary | null
  client: (Person & { phone: string | null }) | null
  /** Someone the desk wrote down who has no account. */
  guest: { name: string, phone: string | null, pet: string | null } | null
  kind: RecordKind
  icon: string
  title: string
  price_syp: number | null
  starts_at: string
  ends_at: string
  days_left: number
  status: BookingStatus
  /** What the desk may turn it into next. */
  next: BookingStatus[]
  by_desk: boolean
  shares_file: boolean
  opens_file: boolean
  notes: string | null
  reply: string | null
  bill: Bill | null
  my_rating?: Rating | null
}

export interface DeskDay {
  date: string
  opens: string | null
  closes: string | null
  waiting: number
  bookings: Booking[]
}

export interface DeskReport {
  month: string
  bookings: Partial<Record<BookingStatus, number>>
  clients: number
  billed: number
  received: number
  owed: number
  by_method: Partial<Record<PayMethod, number>>
  by_day: Record<string, number>
  top: { title: string, n: number }[]
}

export interface Patient {
  pet: PetSummary
  code: string
  client: { id: string, name: string, slug: string, phone: string | null } | null
  bookings: Booking[]
  records: MedicalRecord[]
  bills: Bill[]
}
