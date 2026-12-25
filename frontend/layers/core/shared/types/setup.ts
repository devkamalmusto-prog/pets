import type { GeoPoint, Media } from './api'

export type Look = Record<string, string | number>

/** Parts of the platform the team changes from the admin area. The API sends only what differs from the design. */
export interface Settings {
  look: Look
  brand: { name: string } & Partial<Record<BrandPicture, Media | null>>
  home: { sections: string[], doors: string[] }
  menus: { site: string[], owner: string[], vet: string[], footer: string[] }
  banner: { on: boolean, text: string | null, link: string | null }
  contact: Partial<Record<'phone' | 'email' | 'whatsapp' | 'facebook' | 'instagram' | 'telegram' | 'youtube', string | null>>
  map: { tiles: string, center: GeoPoint, zoom: number }
  service: { closed: boolean, message: string | null }
  app_links: Partial<Record<'android_app' | 'android_prints' | 'apple_app', string | null>>
  community: { photos_per_post: number }
  tags: { designs_per_pet: number }
  tag_colors: Record<string, string | null>
}

export type BrandPicture = 'mark' | 'mark_white' | 'word' | 'dog' | 'cat' | 'share'

/** Where the live connection answers. An empty host is the address the page came from. */
export interface LiveAddress { key: string, host: string | null, port: number | null, secure: boolean | null }

export interface CacheState { on: boolean, seconds: number, stamp: string }

export interface Setup {
  version: string
  settings: { [group in keyof Settings]?: group extends 'look' | 'tag_colors' ? Settings[group] : Partial<Settings[group]> }
  /** Rewritten texts of the screens, by their key. */
  words: Record<string, string>
  caches: { pages: CacheState, app: CacheState }
  /** Where the phone app is found: android, ios. */
  downloads: Record<string, string>
  live: LiveAddress | null
}
