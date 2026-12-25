import type { Branch, ManagedOrganization, Member, Membership } from '#layers/core/shared/types/directory'

/** What managers do with their organizations. */
export const orgApi = {
  mine: endpoint<Membership[]>('org'),
  create: endpoint<ManagedOrganization>('org'),
  one: (id: string) => endpoint<ManagedOrganization>(`org/${id}`),
  branches: (id: string) => endpoint<Branch>(`org/${id}/branches`),
  branch: (id: string, branch: string) => endpoint<Branch>(`org/${id}/branches/${branch}`),
  members: (id: string) => endpoint<Member[]>(`org/${id}/members`),
  invite: (id: string) => endpoint<Member>(`org/${id}/members`),
  change: (id: string, member: string) => endpoint<Member>(`org/${id}/members/${member}`),
  member: (id: string) => endpoint<null>(`org/members/${id}`),
  accept: (id: string) => endpoint<null>(`org/members/${id}/accept`),
}
