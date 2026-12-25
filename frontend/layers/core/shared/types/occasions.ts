import type { Address, Media } from './api'
import type { PetSummary, RequestStatus } from './pets'

export type OccasionKind = 'marriage' | 'outing' | 'birthday' | 'training' | 'show' | 'other'

export interface OccasionGuest {
  id: string
  status: RequestStatus
  /** The guest asked to come. Otherwise the host invited them. */
  asked_to_join: boolean
  mine: boolean
  pet: PetSummary
}

export interface Occasion {
  id: string
  slug: string
  kind: OccasionKind
  icon: string
  title: string
  about: string | null
  photo: Media | null
  starts_at: string
  address: Address
  is_public: boolean
  is_open: boolean
  cancelled: boolean
  max_guests: number | null
  guests_count: number
  host: PetSummary
  hosting: boolean
  guests?: OccasionGuest[]
}
