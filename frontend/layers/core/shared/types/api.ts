/** The one envelope every API answer comes in. */
export interface Envelope<T> {
  success: boolean
  message: string | null
  data: T
  meta: Meta
  errors: Record<string, string[]> | null
}

export interface Meta {
  code?: string
  // Cursor lists
  next_cursor?: string | null
  prev_cursor?: string | null
  // Page lists
  page?: number
  has_more?: boolean
  [key: string]: unknown
}

/** An address in the API together with the type of what it returns. */
export interface Endpoint<T> {
  readonly path: string
  /** Exists for the compiler only. */
  readonly returns?: T
}

export type QueryValue = string | number | boolean | null | undefined
export type Query = Record<string, QueryValue>

export interface Media {
  id: string
  url: string
  thumb_url: string | null
  mime: string
  width: number | null
  height: number | null
  name: string | null
}

export interface Named { id: string, name: string }

export interface GeoPoint { lat: number, lng: number }

export interface Address {
  governorate: Named | null
  city: Named | null
  district: string | null
  address: string | null
  location: GeoPoint | null
}

/** A row of any managed list, as a drop-down shows it. */
export interface Option {
  value: string
  label: string
  icon?: string
  parent?: string
  location?: GeoPoint | null
  slug?: string
  key?: string
  kind?: string
  repeat_days?: number | null
  instructions?: string | null
  needs_reference?: boolean
}
