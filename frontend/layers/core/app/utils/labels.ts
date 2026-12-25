import type { MemberRole, OrganizationKind, ReviewStatus, Weekday, WorkAbility } from '#layers/core/shared/types/directory'
import type { PaymentStatus } from '#layers/core/shared/types/billing'
import type { Comfort } from '#layers/core/shared/types/hosting'
import type { OccasionKind } from '#layers/core/shared/types/occasions'
import type { OrderStatus } from '#layers/core/shared/types/tags'
import type { PetStatus, RecordKind, RequestStatus } from '#layers/core/shared/types/pets'

type Tone = 'soft' | 'mint' | 'amber' | 'red'
interface Look { icon: string, tone: Tone }

/** How each state looks, in one place. The words are in the language files under the same names. */
export const PET_STATUS: Record<PetStatus, Look> = {
  active: { icon: 'paw-print', tone: 'mint' },
  in_care: { icon: 'hand-heart', tone: 'soft' },
  for_adoption: { icon: 'house-heart', tone: 'amber' },
  traveling: { icon: 'plane', tone: 'soft' },
  lost: { icon: 'siren', tone: 'red' },
  memorial: { icon: 'flower-2', tone: 'soft' },
}

export const REQUEST_STATUS: Record<RequestStatus, Look> = {
  pending: { icon: 'clock', tone: 'amber' },
  accepted: { icon: 'circle-check', tone: 'mint' },
  declined: { icon: 'circle-x', tone: 'red' },
  cancelled: { icon: 'ban', tone: 'soft' },
}

export const REVIEW_STATUS: Record<ReviewStatus, Look> = {
  pending: { icon: 'clock', tone: 'amber' },
  approved: { icon: 'badge-check', tone: 'mint' },
  rejected: { icon: 'circle-x', tone: 'red' },
}

export const PAYMENT_STATUS: Record<PaymentStatus, Look> = {
  pending: { icon: 'clock', tone: 'amber' },
  confirmed: { icon: 'circle-check', tone: 'mint' },
  rejected: { icon: 'circle-x', tone: 'red' },
  cancelled: { icon: 'ban', tone: 'soft' },
}

export const ORDER_STATUS: Record<OrderStatus, Look> = {
  waiting: { icon: 'clock', tone: 'amber' },
  paid: { icon: 'credit-card', tone: 'soft' },
  printing: { icon: 'printer', tone: 'soft' },
  shipped: { icon: 'truck', tone: 'soft' },
  delivered: { icon: 'package-check', tone: 'mint' },
  cancelled: { icon: 'ban', tone: 'red' },
}

export const OCCASION_KINDS: Record<OccasionKind, string> = {
  marriage: 'heart',
  outing: 'trees',
  birthday: 'cake',
  training: 'bone',
  show: 'trophy',
  other: 'party-popper',
}

export const RECORD_KINDS: Record<RecordKind, string> = {
  visit: 'stethoscope',
  vaccine: 'syringe',
  deworming: 'worm',
  medication: 'pill',
  surgery: 'scissors',
  lab: 'test-tube',
  allergy: 'wheat-off',
  weight: 'weight',
}

export const ORGANIZATION_KINDS: Record<OrganizationKind, string> = {
  clinic: 'stethoscope',
  shelter: 'house-heart',
  charity: 'hand-heart',
  pharmacy: 'pill',
  store: 'store',
  hotel: 'bed-single',
  grooming: 'scissors',
  training: 'bone',
}

export const GENDER_ICONS = { male: 'mars', female: 'venus' } as const

/** The week as Syria counts it, with the day number JavaScript uses. */
export const WEEK: Record<Weekday, number> = { sat: 6, sun: 0, mon: 1, tue: 2, wed: 3, thu: 4, fri: 5 }

/** A list of names becomes choices with their icons. */
export const choicesOf = <T extends string>(looks: Record<T, string | Look>, label: (key: T) => string) =>
  (Object.keys(looks) as T[]).map((value) => {
    const look = looks[value]
    return { value, label: label(value), icon: typeof look === 'string' ? look : look.icon }
  })

/** What a home that takes pets in can offer. */
export const COMFORTS: readonly (readonly [Comfort, string])[] = [['always_home', 'house'], ['garden', 'trees'], ['no_pets', 'paw-print'], ['no_children', 'user'], ['gives_medicine', 'pill'], ['picks_up', 'car']]

export const MEMBER_ROLES: Record<MemberRole, string> = { manager: 'settings', vet: 'stethoscope', staff: 'user' }
export const WORK_ABILITIES: Record<WorkAbility, string> = { desk: 'calendar-check', bills: 'receipt', chat: 'message-circle', settings: 'settings', posts: 'message-circle-heart', pets: 'paw-print' }
/** What is done at the reception desk. Any one of these opens it. */
export const AT_DESK: WorkAbility[] = ['desk', 'bills', 'chat', 'settings']
