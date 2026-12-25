export interface Site {
  texts: Record<string, string>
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
