import type { Media } from './api'

/** What something costs today, and what it costs without the offer. */
export interface Price {
  list_usd: number
  usd: number
  /** Null until an administrator writes the exchange rate. */
  list_syp: number | null
  syp: number | null
  saving: number
  offer_ends_on: string | null
}

export interface Plan {
  id: string
  name: string
  summary: string | null
  features: string[]
  /** Null means as many pets as the person has. */
  pet_limit: number | null
  months: number
  is_free: boolean
  is_featured: boolean
  price: Price
}

export interface Subscription {
  id: string
  plan_id: string
  name: string
  pet_limit: number | null
  is_free: boolean
  starts_on: string | null
  ends_on: string | null
}

export type PaymentStatus = 'pending' | 'confirmed' | 'rejected' | 'cancelled'

export interface Payment {
  id: string
  number: number
  kind: 'subscription' | 'print_order'
  title: string
  list_usd: number
  amount_usd: number
  amount_syp: number | null
  rate: number | null
  method: string
  reference: string | null
  status: PaymentStatus
  note: string | null
  created_at: string
  decided_at: string | null
  receipt?: Media | null
  buyer?: { name: string, email: string | null, phone: string | null }
}

export interface MySubscription {
  current: Subscription | null
  waiting: Payment | null
  pets_count: number
  paid_until: string | null
}

export interface ExchangeRate {
  id: string
  rate: number
  round_to: number
  author: string | null
  created_at: string
}
