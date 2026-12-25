import type { Media, Named } from './api'
import type { Gender, PetStatus } from './pets'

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
  litters: { id: string, born_on: string, count: number, confirmed: boolean }[]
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
