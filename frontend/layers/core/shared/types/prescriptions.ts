import type { Media } from './api'
import type { PetSummary, Prescription } from './pets'

/** A prescription as whoever holds its code reads it. It names the pet and the doctor, never the owner. */
export interface PublicPrescription {
  code: string
  url: string
  pet: PetSummary & { weight: number | null }
  doctor: {
    name: string
    clinic: string | null
    phone: string | null
    slug: string | null
    person_id: string | null
    license_number: string | null
    specialty: string | null
    photo: Media | null
    logo: Media | null
    area: string | null
  }
  title: string
  visit_reason: string | null
  diagnosis: string | null
  medicines: Prescription[]
  advice: string | null
  recorded_on: string
  next_due_on: string | null
  sealed: boolean
}
