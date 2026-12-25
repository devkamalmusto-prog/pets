import type { Media } from './api'

export interface SiteBlock {
  id: string
  title: string
  body: string | null
  icon: string | null
  picture: Media | null
  button: string | null
  link: string | null
}

export interface Site {
  texts: Record<string, string>
  /** Sections the team wrote for the first page. */
  blocks: SiteBlock[]
  faqs: { question: string, answer: string }[]
  pages: { slug: string, title: string }[]
  totals: { pets: number, vets: number, organizations: number, reunited: number }
}

export interface ContentPage {
  slug: string
  title: string
  summary: string | null
  body: string
  updated_at: string
}
