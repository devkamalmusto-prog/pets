import type { Bill, Booking, Desk, DeskDay, DeskReport, DeskSummary, Offer, OpenPractice, Patient } from '#layers/core/shared/types/clinic'
import type { PetSummary } from '#layers/core/shared/types/pets'
import type { Rating } from '#layers/core/shared/types/ratings'

/** The reader's own pets, to choose who comes. */
export const ownerPets = endpoint<PetSummary[]>('owner/pets')

/** Booking a visit and following it, as the pet's keeper does. */
export const bookingApi = {
  place: (type: string, slug: string) => endpoint<OpenPractice | null>(`public/practices/${segment(type)}/${segment(slug)}`),
  times: (practice: string) => endpoint<Record<string, string[]>>(`public/practices/${practice}/times`),
  all: endpoint<Booking[]>('owner/bookings'),
  book: endpoint<Booking>('owner/bookings'),
  one: (id: string) => endpoint<Booking>(`owner/bookings/${segment(id)}`),
  cancel: (id: string) => endpoint<Booking>(`owner/bookings/${id}/cancel`),
  rate: (id: string) => endpoint<Rating>(`owner/bookings/${id}/rating`),
  bills: endpoint<Bill[]>('owner/bills'),
  bill: (id: string) => endpoint<Bill>(`owner/bills/${segment(id)}`),
}

const at = (desk: string, rest: string) => `desk/${segment(desk)}/${rest}`

/** Running a practice from its desk. */
export const deskApi = {
  mine: endpoint<DeskSummary[]>('desk'),
  one: (desk: string) => endpoint<Desk>(`desk/${segment(desk)}`),
  day: (desk: string) => endpoint<DeskDay>(at(desk, 'day')),
  report: (desk: string) => endpoint<DeskReport>(at(desk, 'report')),
  patients: (desk: string) => endpoint<PetSummary[]>(at(desk, 'patients')),
  patient: (desk: string, pet: string) => endpoint<Patient>(at(desk, `patients/${segment(pet)}`)),

  bookings: (desk: string) => endpoint<Booking[]>(at(desk, 'bookings')),
  write: (desk: string) => endpoint<Booking>(at(desk, 'bookings')),
  booking: (desk: string, booking: string) => endpoint<Booking>(at(desk, `bookings/${segment(booking)}`)),
  step: (desk: string, booking: string) => endpoint<Booking>(at(desk, `bookings/${booking}/step`)),
  file: (desk: string, booking: string) => endpoint<{ pet_id: string, expires_at: string }>(at(desk, `bookings/${booking}/file`)),

  offers: (desk: string) => endpoint<Offer[]>(at(desk, 'offers')),
  addOffer: (desk: string) => endpoint<Offer>(at(desk, 'offers')),
  offer: (desk: string, offer: string) => endpoint<Offer>(at(desk, `offers/${segment(offer)}`)),
  restoreOffer: (desk: string, offer: string) => endpoint<Offer>(at(desk, `offers/${offer}/restore`)),

  bills: (desk: string) => endpoint<Bill[]>(at(desk, 'bills')),
  open: (desk: string) => endpoint<Bill>(at(desk, 'bills')),
  bill: (desk: string, bill: string) => endpoint<Bill>(at(desk, `bills/${segment(bill)}`)),
  take: (desk: string, bill: string) => endpoint<Bill>(at(desk, `bills/${bill}/receipts`)),
  void: (desk: string, bill: string) => endpoint<Bill>(at(desk, `bills/${bill}/void`)),
}
