import type { Address, Media, Named } from './api'
import type { Person } from './people'

export type OrganizationKind = 'clinic' | 'shelter' | 'charity' | 'pharmacy' | 'store' | 'hotel' | 'grooming' | 'training'
export type ReviewStatus = 'pending' | 'approved' | 'rejected'
export type MemberRole = 'manager' | 'vet' | 'staff'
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

export interface Member { id: string, role: MemberRole, accepted: boolean, person: Person }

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

export interface ManagedOrganization extends Organization, UnderReview { deleted_at: string | null }

export interface Membership {
  id: string
  role: MemberRole
  accepted: boolean
  organization: Named & { slug: string, kind: OrganizationKind, icon: string, status: ReviewStatus }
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
  address: Address
  works_at: { name: string, slug: string }[]
  distance_km: number | null
}

export interface ManagedVet extends Vet, UnderReview {}

export type SearchType = 'pet' | 'vet' | 'organization' | 'post' | 'group'

export interface SearchHit {
  id: string
  type: SearchType
  title: string
  subtitle: string | null
  link: string
  icon: string
  image: Media | null
  verified: boolean
  distance_km: number | null
}
