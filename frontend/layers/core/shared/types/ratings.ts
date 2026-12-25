import type { Person } from './people'

/** The average of all ratings. Null until the first one arrives. */
export interface Stars { stars: number, count: number }

export type RatedKind = 'vet' | 'organization' | 'host'

export interface Rating {
  id: string
  stars: number
  words: string | null
  reply: string | null
  replied_at: string | null
  author: Person
  subject: { type: RatedKind, id: string }
  created_at: string
  deleted_at?: string
}
