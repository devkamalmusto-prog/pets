import type { Address, Media, Named } from './api'
import type { FamilyChart } from './family'
import type { Person } from './people'
import type { Appointment } from './schedule'
import type { QrLook } from './tags'

export type Gender = 'male' | 'female'
export type PetStatus = 'active' | 'in_care' | 'for_adoption' | 'traveling' | 'lost' | 'memorial'
export type RequestStatus = 'pending' | 'accepted' | 'declined' | 'cancelled'
export type RecordKind = 'visit' | 'vaccine' | 'deworming' | 'medication' | 'surgery' | 'lab' | 'allergy' | 'weight'

/** What any list needs to show a pet. Every other pet type starts from here. */
export interface PetSummary extends Named {
  slug: string
  species: Named & { icon: string }
  breed: string | null
  gender: Gender | null
  birth_date: string | null
  is_age_verified: boolean
  photo: Media | null
  status: PetStatus
  seeks_mate: boolean
  address?: Address
}

export interface DeletedPet extends PetSummary {
  deleted_at: string
  linked: Record<string, number>
}

interface PetTraits {
  is_birth_estimated: boolean
  color: string | null
  coat_type: string | null
  is_neutered: boolean | null
  distinctive_marks: string | null
  temperament: string | null
  allergies: string | null
  chronic_conditions: string | null
  dietary_notes: string | null
  emergency_instructions: string | null
  is_public: boolean
}

export interface CardPrivacy {
  show_owner: boolean
  show_area: boolean
  show_health: boolean
  show_phone: boolean
  show_family: boolean
  lost_show_phone: boolean
  lost_show_health: boolean
}

/** The file as its keeper sees it. */
export interface Pet extends PetSummary, PetTraits {
  address: Address
  breed_id: string | null
  organization_id: string | null
  microchip_number: string | null
  passport_number: string | null
  weight_kg: number | null
  blood_type: string | null
  qr: { code: string, url: string, privacy: CardPrivacy }
  created_at: string
}

/** Whom to call about a lost pet. */
export interface CardContact { role: 'organization' | 'owner' | 'emergency', name: string | null, phone: string }

export interface CardVaccine { title: string, recorded_on: string, sealed: boolean }

/** The card other people see. What the keeper hides arrives as null. */
export interface PetCard extends PetSummary, PetTraits {
  code: string
  url: string
  followers_count: number
  updated_at: string
  address: Address
  owner: { id: string, type: 'person' | 'organization', name: string, slug: string, avatar: Media | null } | null
  phone: string | null
  contacts: CardContact[]
  health: { vaccines: CardVaccine[], doctor?: { name: string, clinic_name: string | null, phone: string | null } | null } | null
  alert: CardAlert | null
  look: QrLook | null
  family: FamilyChart | null
}

export interface CardAlert {
  id: string
  last_seen_at: string
  notes: string | null
  reward: string | null
  area: string
  location: { lat: number, lng: number } | null
}

export interface VetPetFile extends PetCard {
  microchip_number: string | null
  weight_kg: number | null
  blood_type: string | null
}

export interface CareStay {
  id: string
  caretaker_name: string
  caretaker_phone: string | null
  notes: string | null
  starts_on: string
  ends_on: string
  is_open: boolean
  url: string
}

interface PetRequest {
  id: string
  pet: PetSummary
  status: RequestStatus
  incoming: boolean
  created_at: string
}

export interface Transfer extends PetRequest { from: Person, to: Person, message: string | null }
export interface AdoptionRequest extends PetRequest { person: Person, phone: string | null, message: string }
export interface PedigreeClaim extends PetRequest { role: 'sire' | 'dam', newborns: number, parent: PetSummary, person: Person }

export interface Doctor extends Named {
  clinic_name: string | null
  phone: string | null
  is_primary: boolean
  visits_count: number
  last_visit_on: string | null
  notes: string | null
  vet_slug: string | null
}

/** With times and days, the medicine also joins the pet's schedule. */
export interface Prescription { name: string, dose: string | null, how?: string | null, times_per_day?: number | null, days?: number | null }

export interface MedicalRecord {
  id: string
  kind: RecordKind
  icon: string
  title: string
  protocol: Named | null
  recorded_on: string
  next_due_on: string | null
  visit_reason: string | null
  symptoms: string | null
  diagnosis: string | null
  notes: string | null
  prescriptions: Prescription[]
  /** What the vet asks the keeper to do at home. */
  advice: string | null
  /** The address of the written prescription, for sharing and printing. */
  rx_url: string | null
  weight_kg: number | null
  temperature: number | null
  doctor: Doctor | null
  attachments: Media[]
  amends_id: string | null
  sealed: boolean
  deleted_at: string | null
}

export interface Reminder {
  id: string
  kind: RecordKind
  icon: string
  title: string
  protocol_id: string | null
  due_on: string
  days_left: number
  is_mandatory: boolean
  pet?: PetSummary
}

export interface WeightPoint { on: string, kg: number }

export interface VisitPin { pin: string, expires_at: string }

export interface LostAlert {
  id: string
  pet: PetSummary
  last_seen_at: string
  notes: string | null
  reward: string | null
  status: 'active' | 'found' | 'cancelled'
  address: Address
  radius_km: number
  notified_count: number
  sightings_count?: number
  distance_km: number | null
  resolved_at: string | null
  created_at: string
}

export interface LostAlertDetails extends LostAlert { card: PetCard }
export interface OwnerLostAlert extends LostAlert { sightings: Sighting[] }

export interface Sighting {
  id: string
  source: string
  phone: string | null
  note: string | null
  location: { lat: number, lng: number }
  seen_at: string
  photos: Media[]
}

export interface VetDashboard {
  sealed_total: number
  sealed_this_month: number
  patients_total: number
  open: { pet: PetSummary, expires_at: string }[]
  upcoming: { pet: PetSummary, title: string, due_on: string }[]
  appointments: (Appointment & { pet: PetSummary })[]
}
