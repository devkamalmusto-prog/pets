import type { Media } from '#layers/core/shared/types/api'
import type { ReferenceField } from './admin'

export interface SettingGroup {
  key: string
  icon: string
  /** Whether the site and the app show the values. The rest are rules of the server. */
  shared: boolean
  /** Names of the values that differ from the original. */
  changed: string[]
}

export interface GroupForm {
  key: string
  icon: string
  fields: ReferenceField[]
  values: Record<string, unknown>
  changed: string[]
  pictures: Record<string, Media>
}

export type WordScope = 'ui' | 'api'
export type Spoken = Partial<Record<'ar' | 'en', string>>
/** Messages the API writes itself, and every text the team rewrote. */
export interface Wording { originals: Record<string, Spoken>, edits: Record<WordScope, Record<string, Spoken>> }
export interface Word { scope: WordScope, key: string, original: Spoken, edit?: Spoken }

export interface CacheArea { key: string, icon: string, on: boolean, seconds: number, cleared_at: string | null }

export interface AppRelease {
  id: string
  platform: 'android' | 'ios'
  version: string
  notes: Spoken | null
  link: string | null
  is_required: boolean
  is_stopped: boolean
  created_at: string
  deleted_at: string | null
}
