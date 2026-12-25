import type { Account, Notice, Person } from '#layers/core/shared/types/people'
import type { MySubscription, Payment } from '#layers/core/shared/types/billing'
import type { Mating, Pedigree, WrittenRelative } from '#layers/core/shared/types/family'
import type { Occasion } from '#layers/core/shared/types/occasions'
import type { Agenda } from '#layers/core/shared/types/schedule'
import type { PrintOrder, QrDesign } from '#layers/core/shared/types/tags'
import type { ManagedVet } from '#layers/core/shared/types/directory'
import type {
  AdoptionRequest, CardPrivacy, CareStay, Doctor, MedicalRecord, OwnerLostAlert, PedigreeClaim, Pet, PetSummary, Reminder, Transfer, VisitPin, WeightPoint,
} from '#layers/core/shared/types/pets'

const pet = (id: string) => `owner/pets/${id}`

/** Everything an owner does with their pets. */
export const ownerApi = {
  pets: endpoint<PetSummary[]>('owner/pets'),
  create: endpoint<Pet>('owner/pets'),
  pet: (id: string) => endpoint<Pet>(pet(id)),
  restore: (id: string) => endpoint<Pet>(`${pet(id)}/restore`),
  purge: (id: string) => endpoint<null>(`${pet(id)}/purge`),
  status: (id: string) => endpoint<Pet>(`${pet(id)}/status`),
  privacy: (id: string) => endpoint<CardPrivacy>(`${pet(id)}/privacy`),
  transfer: (id: string) => endpoint<Transfer>(`${pet(id)}/transfer`),

  due: (id: string) => endpoint<Reminder[]>(`${pet(id)}/next-due`),
  reminders: endpoint<Reminder[]>('owner/reminders'),
  agenda: endpoint<Agenda>('owner/agenda'),
  restoreRecord: (id: string, record: string) => endpoint<MedicalRecord>(`${pet(id)}/records/${record}/restore`),
  weights: (id: string) => endpoint<WeightPoint[]>(`${pet(id)}/weights`),
  doctors: (id: string) => endpoint<Doctor[]>(`${pet(id)}/doctors`),
  addDoctor: (id: string) => endpoint<Doctor>(`${pet(id)}/doctors`),
  doctor: (id: string, doctor: string) => endpoint<Doctor>(`${pet(id)}/doctors/${doctor}`),
  pin: (id: string) => endpoint<VisitPin>(`${pet(id)}/vet-pin`),

  pedigree: (id: string) => endpoint<Pedigree>(`${pet(id)}/pedigree`),
  parents: (id: string) => endpoint<null>(`${pet(id)}/parents`),
  parent: (id: string, role: 'sire' | 'dam') => endpoint<null>(`${pet(id)}/parents/${role}`),
  writeRelative: (id: string) => endpoint<WrittenRelative>(`${pet(id)}/relatives`),
  relative: (id: string, relative: string) => endpoint<WrittenRelative>(`${pet(id)}/relatives/${relative}`),
  litters: (id: string) => endpoint<null>(`${pet(id)}/litters`),
  matings: endpoint<Mating[]>('owner/matings'),
  addMating: (id: string) => endpoint<Mating>(`${pet(id)}/matings`),
  mating: (id: string) => endpoint<Mating>(`owner/matings/${id}`),
  answerMating: (id: string) => endpoint<Mating>(`owner/matings/${id}/respond`),
  children: (id: string) => endpoint<null>(`${pet(id)}/children`),
  child: (id: string, child: string) => endpoint<null>(`${pet(id)}/children/${child}`),
  claims: endpoint<PedigreeClaim[]>('owner/pedigree-verifications'),
  answerClaim: (id: string) => endpoint<null>(`owner/pedigree-verifications/${id}/respond`),

  care: (id: string) => endpoint<CareStay[]>(`${pet(id)}/care`),
  startCare: (id: string) => endpoint<CareStay>(`${pet(id)}/care`),
  closeCare: (id: string, stay: string) => endpoint<null>(`${pet(id)}/care/${stay}/close`),

  designs: (id: string) => endpoint<QrDesign[]>(`${pet(id)}/designs`),
  addDesign: (id: string) => endpoint<QrDesign>(`${pet(id)}/designs`),
  design: (id: string, design: string) => endpoint<QrDesign>(`${pet(id)}/designs/${design}`),
  mainDesign: (id: string, design: string) => endpoint<QrDesign>(`${pet(id)}/designs/${design}/main`),
  orders: endpoint<PrintOrder[]>('owner/print-orders'),
  order: endpoint<PrintOrder>('owner/print-orders'),

  occasions: endpoint<Occasion[]>('owner/occasions'),
  planOccasion: endpoint<Occasion>('owner/occasions'),
  occasion: (id: string) => endpoint<Occasion>(`owner/occasions/${id}`),
  cancelOccasion: (id: string) => endpoint<Occasion>(`owner/occasions/${id}/cancel`),
  invite: (id: string) => endpoint<null>(`owner/occasions/${id}/guests`),
  join: (id: string) => endpoint<null>(`owner/occasions/${id}/join`),
  answerGuest: (id: string) => endpoint<null>(`owner/occasion-guests/${id}/respond`),
  leaveOccasion: (id: string) => endpoint<null>(`owner/occasion-guests/${id}`),

  alert: (id: string) => endpoint<OwnerLostAlert | null>(`${pet(id)}/lost-alert`),
  reportLost: (id: string) => endpoint<OwnerLostAlert>(`${pet(id)}/lost-alert`),
  resolveAlert: (id: string) => endpoint<null>(`owner/lost-alerts/${id}/resolve`),

  adopt: (slug: string) => endpoint<AdoptionRequest>(`owner/adopt/${segment(slug)}`),
  adoption: (id: string) => endpoint<AdoptionRequest>(`owner/adoption-requests/${id}`),
  adoptions: endpoint<AdoptionRequest[]>('owner/adoption-requests'),
  answerAdoption: (id: string, answer: 'accept' | 'decline') => endpoint<null>(`owner/adoption-requests/${id}/${answer}`),
  transfers: endpoint<Transfer[]>('owner/transfers'),
  answerTransfer: (id: string, answer: 'accept' | 'decline' | 'cancel') => endpoint<{ pet_id: string } | null>(`owner/transfers/${id}/${answer}`),
}

/** What the account pays for. */
export const billingApi = {
  mine: endpoint<MySubscription>('owner/subscription'),
  subscribe: endpoint<Payment>('owner/subscriptions'),
  payments: endpoint<Payment[]>('owner/payments'),
  cancel: (id: string) => endpoint<Payment>(`owner/payments/${id}/cancel`),
}

/** The person's own account, whatever their role. */
export const accountApi = {
  me: endpoint<Account>('me'),
  password: endpoint<null>('me/password'),
  everywhere: endpoint<null>('auth/logout-everywhere'),
  contact: endpoint<null>('me/contact'),
  blocks: endpoint<Person[]>('me/blocks'),
  block: (id: string) => endpoint<null>(`me/blocks/${id}`),
  confirmContact: endpoint<Account>('me/contact/confirm'),
  removeContact: (kind: 'email' | 'phone') => endpoint<Account>(`me/contact/${kind}`),
  notices: endpoint<Notice[]>('me/notifications'),
  read: endpoint<null>('me/notifications/read'),
  vet: endpoint<ManagedVet | null>('me/vet-profile'),
}
