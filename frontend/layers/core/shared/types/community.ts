import type { Media, Named } from './api'
import type { Person } from './people'
import type { PetSummary } from './pets'

export type Visibility = 'everyone' | 'followers'

export interface Post {
  id: string
  body: string
  visibility: Visibility
  author: Person
  organization: { id: string, name: string, slug: string, logo?: Media | null } | null
  group: { name: string, slug: string } | null
  pets: PetSummary[]
  photos: Media[]
  reactions_count: number
  comments_count: number
  reacted: boolean
  saved: boolean
  tags: string[]
  mine: boolean
  created_at: string
  deleted_at: string | null
}

export interface PostComment {
  id: string
  body: string
  person: Person
  mine: boolean
  replies?: PostComment[]
  created_at: string
}

export interface PostTag { tag: string, posts: number }

export interface Group extends Named {
  slug: string
  about: string | null
  species: { name: string, icon: string } | null
  governorate: string | null
  cover: Media | null
  members_count: number
  joined: boolean
}
