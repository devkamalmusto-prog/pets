import type { Look, Settings, Setup } from '../types/setup'

/** How the platform was designed. Whatever the team changes comes over it. */
export const DESIGNED: Settings = {
  look: {},
  brand: { name: 'Pety' },
  home: {
    sections: ['hero', 'doors', 'card', 'app', 'blocks', 'tags', 'steps', 'plans', 'syria', 'faq'],
    doors: ['vets', 'clinics', 'shelters', 'stores', 'adopt', 'community'],
  },
  menus: {
    site: ['home', 'directory', 'lost', 'adopt', 'occasions', 'community', 'pricing'],
    owner: ['home', 'my_pets', 'agenda', 'bookings', 'requests', 'directory', 'community'],
    vet: ['overview', 'open_visit', 'desk', 'chat', 'directory', 'community'],
    footer: ['directory', 'vets', 'adopt', 'lost', 'community', 'hosts', 'occasions', 'pricing'],
  },
  banner: { on: false, text: null, link: null },
  contact: {},
  map: { tiles: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', center: { lat: 34.9, lng: 38.2 }, zoom: 6 },
  service: { closed: false, message: null },
  app_links: {},
  community: { photos_per_post: 4 },
  tags: { designs_per_pet: 12 },
  tag_colors: {},
}

export const NO_SETUP: Setup = {
  version: '0',
  settings: {},
  words: {},
  caches: { pages: { on: true, seconds: 60, stamp: '0' }, app: { on: true, seconds: 604800, stamp: '0' } },
  downloads: {},
  live: null,
}

const CORNERS = { 'lg': 8, 'xl': 12, '2xl': 16, '3xl': 24, 'control': 14, 'tile': 22, 'panel': 28 }
const part = (size: number, percent: number) => Number((size * percent / 100).toFixed(4))

/** Sizes are parts of a hundred of the designed ones. */
const SIZES: Record<string, (percent: number) => Record<string, string>> = {
  corners: percent => Object.fromEntries(Object.entries(CORNERS).map(([name, size]) => [`--radius-${name}`, `${part(size, percent)}px`])),
  letters: percent => ({ 'font-size': `${percent}%` }),
  icons: percent => ({ '--icons': String(part(1, percent)) }),
  spacing: percent => ({ '--spacing': `${part(0.25, percent)}rem` }),
}

/** The changed colours and sizes as one style rule. Empty when the design was left as it is. */
export function lookStyle(look: Look = {}): string {
  const rules = Object.entries(look).flatMap(([name, value]) => typeof value === 'number'
    ? Object.entries(SIZES[name]?.(value) ?? {}).map(([rule, size]) => `${rule}:${size}`)
    : /^#[0-9a-f]{6}$/i.test(value) ? [`--color-${name.replace('_', '-')}:${value}`] : [])
  return rules.length ? `html:root{${rules.join(';')}}` : ''
}

interface Words { [key: string]: Words | string }

/** The texts of one language with the rewritten ones in place. The original stays untouched, because every visitor shares it. */
export function rewrite<T extends object>(texts: T, words: Record<string, string>): T {
  const result = { ...texts } as Words
  const copied = new Set<Words>([result])
  for (const [key, text] of Object.entries(words)) {
    const path = key.split('.')
    const last = path.pop()!
    let part = result
    for (const step of path) {
      const next = part[step]
      const own = typeof next === 'object' && copied.has(next) ? next : { ...(typeof next === 'object' ? next : {}) }
      copied.add(own)
      part = part[step] = own
    }
    // "@" starts a link to another text, so a plain one is written as a letter.
    part[last] = text.replace(/@/g, '{\'@\'}')
  }
  return result as T
}
