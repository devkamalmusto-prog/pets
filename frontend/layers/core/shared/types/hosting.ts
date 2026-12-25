import type { Address, Media } from './api'
import type { Person } from './people'
import type { PetSummary } from './pets'
import type { Rating, Stars } from './ratings'

export type Comfort = 'garden' | 'no_pets' | 'no_children' | 'gives_medicine' | 'picks_up' | 'always_home'
export type StayStatus = 'open' | 'asked' | 'offered' | 'accepted' | 'declined' | 'cancelled' | 'returned' | 'settled'

/** Someone who takes pets in at home for some days. */
export interface Host {
  id: string
  person: Person
  is_open: boolean
  about: string | null
  /** The kinds they take, by id. An empty list takes any. */
  species: string[]
  comforts: Comfort[]
  max_pets: number
  /** Null when they ask for nothing. */
  price_per_day: number | null
  address: Address
  photos: Media[]
  rating: Stars | null
  takes_messages: boolean
  distance_km: number | null
}

/** The phone shows only once both sides agreed. */
export interface Reachable extends Person { phone: string | null }

/** Days a pet spends at someone's home, from the first request to its return. */
export interface Stay {
  id: string
  pet: PetSummary
  owner: Reachable
  host: Reachable | null
  side: 'owner' | 'host' | null
  status: StayStatus
  my_turn: boolean
  starts_on: string
  ends_on: string
  days: number
  message: string | null
  price_per_day: number | null
  total: number | null
  area: string
  conversation_id: string | null
  /** The care page of the pet, for the days it is there. */
  guide: string | null
  /** How many people offered to take it in. */
  offers: number
  answers?: Stay[]
  rating?: Rating | null
  created_at: string
}
