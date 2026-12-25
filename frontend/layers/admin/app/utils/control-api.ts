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
