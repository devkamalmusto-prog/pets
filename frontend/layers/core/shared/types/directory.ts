import type { Address, Media, Named } from './api'
import type { Person } from './people'
import type { Stars } from './ratings'

export type OrganizationKind = 'clinic' | 'shelter' | 'charity' | 'pharmacy' | 'store' | 'hotel' | 'grooming' | 'training'
export type ReviewStatus = 'pending' | 'approved' | 'rejected'
export type MemberRole = 'manager' | 'vet' | 'staff'
/** What a member may do for the organization. Managers may do everything. */
export type WorkAbility = 'desk' | 'bills' | 'chat' | 'settings' | 'posts' | 'pets'
export type Weekday = 'sat' | 'sun' | 'mon' | 'tue' | 'wed' | 'thu' | 'fri'
export type WorkingHours = Partial<Record<Weekday, { open: string, close: string }>>

export interface Branch {
  id: string
  name: string | null
  phone: string | null
  is_main: boolean
  working_hours: WorkingHours | null
  address: Address
}

export interface Member { id: string, role: MemberRole, abilities: WorkAbility[], accepted: boolean, person: Person }

export interface Organization extends Named {
  kind: OrganizationKind
  icon: string
  slug: string
  about: string | null
  logo: Media | null
  cover: Media | null
  phone: string
  whatsapp: string | null
  email: string | null
  website: string | null
  services: string[]
  is_emergency: boolean
  verified: boolean
  followers_count: number
  rating: Stars | null
  takes_bookings: boolean
  branches: Branch[]
  distance_km: number | null
}

export interface OrganizationProfile extends Organization { team: Member[] }

/** What managers and reviewers see on top of the public profile. */
interface UnderReview {
  license_number: string | null
  license: Media | null
  status: ReviewStatus
  review_note: string | null
  created_at: string
}

export interface ManagedOrganization extends Organization, UnderReview { has_desk: boolean, deleted_at: string | null }

export interface Membership {
  id: string
  role: MemberRole
  abilities: WorkAbility[]
  accepted: boolean
  organization: Named & { slug: string, kind: OrganizationKind, icon: string, status: ReviewStatus, has_desk: boolean }
}

export interface Vet {
  id: string
  slug: string
  person: Person
  specialty: Named | null
  about: string | null
  phone: string | null
  experience_years: number | null
  verified: boolean
  followers_count: number
  rating: Stars | null
  takes_bookings: boolean
  address: Address
  works_at: { name: string, slug: string }[]
  distance_km: number | null
}

export interface ManagedVet extends Vet, UnderReview {}

export type SearchType = 'pet' | 'vet' | 'organization' | 'post' | 'group' | 'occasion' | 'host'

export interface SearchHit {
  id: string
  type: SearchType
  title: string
  subtitle: string | null
  link: string
  icon: string
  image: Media | null
  verified: boolean
  rating: number | null
  /** Short facts by their key: open at night, takes cats, free. */
  marks: string[]
  distance_km: number | null
}
