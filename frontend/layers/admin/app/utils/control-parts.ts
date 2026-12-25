import type { ReferenceField } from '#layers/admin/shared/types/admin'

/** The parts of the control page. Groups the API adds later land in the last one by themselves. */
export const CONTROL_PARTS = {
  face: ['look', 'brand', 'home', 'menus', 'banner', 'contact', 'map', 'tag_colors'],
  running: ['service', 'app_links'],
  limits: [] as string[],
}

/** Long groups open in tabs: the icon of each part, and the fields it holds. */
export const FORM_PARTS: Record<string, Record<string, { icon: string, fields: string[] }>> = {
  look: {
    identity: { icon: 'palette', fields: ['brand', 'brand_2', 'deep', 'white', 'mint', 'mint_2'] },
    grounds: { icon: 'panels-top-left', fields: ['page', 'card', 'well', 'well_2', 'line', 'edge', 'ink', 'mute'] },
    states: { icon: 'circle-check', fields: ['mint_ink', 'mint_well', 'red', 'red_2', 'red_well', 'amber', 'amber_ink', 'amber_well', 'male', 'female'] },
    sizes: { icon: 'ruler', fields: ['letters', 'icons', 'corners', 'spacing'] },
  },
  home: { sections: { icon: 'rows-3', fields: ['sections'] }, doors: { icon: 'grid-2x2', fields: ['doors'] } },
  menus: {
    site: { icon: 'globe', fields: ['site'] },
    owner: { icon: 'paw-print', fields: ['owner'] },
    vet: { icon: 'stethoscope', fields: ['vet'] },
    footer: { icon: 'link', fields: ['footer'] },
  },
}

/** Pictures of the places a menu or the first page can show. */
export const PLACE_ICONS: Record<string, string> = {
  hero: 'panels-top-left', doors: 'grid-2x2', card: 'id-card', app: 'smartphone', blocks: 'rows-3', tags: 'qr-code', steps: 'calendar-check', plans: 'badge-percent', syria: 'map', faq: 'circle-help',
}

/** What the team writes about a version of the phone app. */
export const RELEASE_FIELDS: ReferenceField[] = [
  { name: 'notes', type: 'translated_long', required: false },
  { name: 'platform', type: 'choice', required: true, choices: ['android', 'ios'] },
  { name: 'version', type: 'text', required: true },
  { name: 'link', type: 'link', required: false },
  { name: 'is_required', type: 'toggle', required: false },
  { name: 'is_stopped', type: 'toggle', required: false },
]
