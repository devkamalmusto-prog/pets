import type { Account, Notice } from '#layers/core/shared/types/people'
import type { ManagedVet } from '#layers/core/shared/types/directory'
import type {
  AdoptionRequest, CardPrivacy, CareStay, Doctor, MedicalRecord, OwnerLostAlert, PedigreeClaim, Pedigree, Pet, PetSummary, Reminder, Transfer, VisitPin, WeightPoint,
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
  records: (id: string) => endpoint<MedicalRecord[]>(`${pet(id)}/records`),
  record: (id: string, record: string) => endpoint<MedicalRecord>(`${pet(id)}/records/${record}`),
  addRecord: (id: string) => endpoint<MedicalRecord>(`${pet(id)}/records`),
  restoreRecord: (id: string, record: string) => endpoint<MedicalRecord>(`${pet(id)}/records/${record}/restore`),
  weights: (id: string) => endpoint<WeightPoint[]>(`${pet(id)}/weights`),
  doctors: (id: string) => endpoint<Doctor[]>(`${pet(id)}/doctors`),
  addDoctor: (id: string) => endpoint<Doctor>(`${pet(id)}/doctors`),
  doctor: (id: string, doctor: string) => endpoint<Doctor>(`${pet(id)}/doctors/${doctor}`),
  pin: (id: string) => endpoint<VisitPin>(`${pet(id)}/vet-pin`),

  pedigree: (id: string) => endpoint<Pedigree>(`${pet(id)}/pedigree`),
  parents: (id: string) => endpoint<null>(`${pet(id)}/parents`),
  parent: (id: string, role: 'sire' | 'dam') => endpoint<null>(`${pet(id)}/parents/${role}`),
  litters: (id: string) => endpoint<null>(`${pet(id)}/litters`),
  claims: endpoint<PedigreeClaim[]>('owner/pedigree-verifications'),
  answerClaim: (id: string) => endpoint<null>(`owner/pedigree-verifications/${id}/respond`),

  care: (id: string) => endpoint<CareStay[]>(`${pet(id)}/care`),
  startCare: (id: string) => endpoint<CareStay>(`${pet(id)}/care`),
  closeCare: (id: string, stay: string) => endpoint<null>(`${pet(id)}/care/${stay}/close`),

  alert: (id: string) => endpoint<OwnerLostAlert | null>(`${pet(id)}/lost-alert`),
  reportLost: (id: string) => endpoint<OwnerLostAlert>(`${pet(id)}/lost-alert`),
  resolveAlert: (id: string) => endpoint<null>(`owner/lost-alerts/${id}/resolve`),

  adopt: (slug: string) => endpoint<AdoptionRequest>(`owner/adopt/${segment(slug)}`),
  adoptions: endpoint<AdoptionRequest[]>('owner/adoption-requests'),
  answerAdoption: (id: string, answer: 'accept' | 'decline') => endpoint<null>(`owner/adoption-requests/${id}/${answer}`),
  transfers: endpoint<Transfer[]>('owner/transfers'),
  answerTransfer: (id: string, answer: 'accept' | 'decline' | 'cancel') => endpoint<{ pet_id: string } | null>(`owner/transfers/${id}/${answer}`),
}

/** The person's own account, whatever their role. */
export const accountApi = {
  me: endpoint<Account>('me'),
  password: endpoint<null>('me/password'),
  everywhere: endpoint<null>('auth/logout-everywhere'),
  notices: endpoint<Notice[]>('me/notifications'),
  read: endpoint<null>('me/notifications/read'),
  vet: endpoint<ManagedVet | null>('me/vet-profile'),
}
