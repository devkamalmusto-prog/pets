import type { AppRelease, CacheArea, GroupForm, SettingGroup, Wording } from '#layers/admin/shared/types/control'

/** Everything the team changes about the platform itself. */
export const controlApi = {
  groups: endpoint<SettingGroup[]>('admin/settings'),
  group: (key: string) => endpoint<GroupForm>(`admin/settings/${key}`),
  words: endpoint<Wording>('admin/words'),
  caches: endpoint<CacheArea[]>('admin/caches'),
  clearCaches: endpoint<null>('admin/caches/clear'),
  releases: endpoint<AppRelease[]>('admin/releases'),
  release: (id: string) => endpoint<AppRelease>(`admin/releases/${id}`),
  restoreRelease: (id: string) => endpoint<AppRelease>(`admin/releases/${id}/restore`),
  purgeRelease: (id: string) => endpoint<null>(`admin/releases/${id}/purge`),
}

/** The parts of the control page. Groups the API adds later land in the last one by themselves. */
export const CONTROL_PARTS = {
  face: ['look', 'brand', 'home', 'menus', 'banner', 'contact', 'map', 'tag_colors'],
  running: ['service'],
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
