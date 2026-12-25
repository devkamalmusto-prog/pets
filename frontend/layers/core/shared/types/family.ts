import type { Media, Named } from './api'
import type { Person } from './people'
import type { Gender, PetStatus, PetSummary, RequestStatus } from './pets'

export type RelativeKind = 'ancestor' | 'sibling' | 'child' | 'mate'

/** Anyone in a family tree: a pet with a card, or one the owner only wrote about. */
export interface FamilyNode extends Named {
  written: boolean
  mine: boolean
  breed: string | null
  gender: Gender | null
  birth_year: number | null
  photo: Media | null
  slug: string | null
  status: PetStatus | null
  note: string | null
}

export interface FamilyChart {
  /** "s" is the father, "d" the mother, "sd" the father's mother, and so on. */
  ancestors: Record<string, FamilyNode>
  siblings: FamilyNode[]
  offspring: FamilyNode[]
  mates: FamilyNode[]
}

export interface Pedigree extends FamilyChart {
  pending: ('sire' | 'dam')[]
  matings: Mating[]
  litters: Litter[]
}

export interface Litter { id: string, born_on: string, count: number, confirmed: boolean, mate: string | null, names: string[] }

/** Two pets that met or will meet. It stands in the tree of both once both keepers agree. */
export interface Mating {
  id: string
  male: PetSummary
  female: PetSummary
  male_owner: Person
  female_owner: Person
  /** Who wrote it down. */
  person: Person
  status: RequestStatus
  incoming: boolean
  met_on: string | null
  planned: boolean
  expected_on: string | null
  note: string | null
  litters: number
  created_at: string
}

export interface WrittenRelative extends Named {
  kind: RelativeKind
  place: string | null
  gender: Gender | null
  breed: Named | null
  photo: Media | null
  birth_year: number | null
  note: string | null
}
