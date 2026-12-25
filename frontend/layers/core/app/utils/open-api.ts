import type { Organization, OrganizationProfile, SearchHit, Vet } from '#layers/core/shared/types/directory'
import type { Group, Post, PostComment, PostTag } from '#layers/core/shared/types/community'
import type { Host, Stay } from '#layers/core/shared/types/hosting'
import type { PublicPrescription } from '#layers/core/shared/types/prescriptions'
import type { ContentPage, Site } from '#layers/core/shared/types/content'
import type { Plan } from '#layers/core/shared/types/billing'
import type { Occasion } from '#layers/core/shared/types/occasions'
import type { PrintProduct } from '#layers/core/shared/types/tags'
import type { PersonProfile } from '#layers/core/shared/types/people'
import type { RatedKind, Rating } from '#layers/core/shared/types/ratings'
import type { CareStay, LostAlert, LostAlertDetails, PetCard, PetSummary } from '#layers/core/shared/types/pets'

/** What anyone may read. */
export const openApi = {
  site: endpoint<Site>('public/site'),
  /** Where a page may read an uploaded public picture, not only show it. */
  picture: (file: string) => `public/media/${file}`,
  page: (slug: string) => endpoint<ContentPage>(`public/pages/${segment(slug)}`),
  search: endpoint<SearchHit[]>('public/search'),

  organizations: endpoint<Organization[]>('public/organizations'),
  organization: (slug: string) => endpoint<OrganizationProfile>(`public/organizations/${segment(slug)}`),
  vets: endpoint<Vet[]>('public/vets'),
  vet: (slug: string) => endpoint<Vet>(`public/vets/${segment(slug)}`),

  pets: endpoint<PetSummary[]>('public/pets'),
  card: (slug: string) => endpoint<PetCard>(`public/pets/${segment(slug)}`),
  scan: (code: string) => endpoint<PetCard>(`public/qr/${segment(code)}`),
  ping: (code: string) => endpoint<null>(`public/qr/${segment(code)}/gps-ping`),
  care: (token: string) => endpoint<PetCard & { stay: CareStay }>(`public/care/${segment(token)}`),

  ratings: (kind: RatedKind, id: string) => endpoint<Rating[]>(`public/ratings/${kind}/${id}`),

  plans: endpoint<Plan[]>('public/plans'),
  printProducts: endpoint<PrintProduct[]>('public/print-products'),
  occasions: endpoint<Occasion[]>('public/occasions'),
  occasion: (slug: string) => endpoint<Occasion>(`public/occasions/${segment(slug)}`),

  lost: endpoint<LostAlert[]>('public/lost-pets'),
  alert: (id: string) => endpoint<LostAlertDetails>(`public/lost-pets/${segment(id)}`),
  sighting: (id: string) => endpoint<null>(`public/lost-pets/${segment(id)}/sightings`),

  feed: endpoint<Post[]>('public/feed'),
  tags: endpoint<PostTag[]>('public/post-tags'),
  post: (id: string) => endpoint<Post>(`public/posts/${segment(id)}`),
  comments: (id: string) => endpoint<PostComment[]>(`public/posts/${segment(id)}/comments`),
  groups: endpoint<Group[]>('public/groups'),
  group: (slug: string) => endpoint<Group>(`public/groups/${segment(slug)}`),
  hosts: endpoint<Host[]>('public/hosts'),
  host: (slug: string) => endpoint<Host>(`public/hosts/${segment(slug)}`),
  stayCalls: endpoint<Stay[]>('public/stay-calls'),
  prescription: (code: string) => endpoint<PublicPrescription>(`public/prescriptions/${segment(code)}`),
  person: (slug: string) => endpoint<PersonProfile>(`public/people/${segment(slug)}`),
}
