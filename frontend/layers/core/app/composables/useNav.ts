export type Area = 'site' | 'owner' | 'vet' | 'admin'
export interface NavItem { to: string, icon: string, label: string }

/** Main links of each area. The bar at the top and the bar at the bottom read the same list. */
export function useNav() {
  const route = useRoute()
  const { t } = useI18n()
  const { can } = useSession()

  const path = computed(() => route.path.replace(/^\/en(?=\/|$)/, '') || '/')
  const inside = (root: string) => path.value === root || path.value.startsWith(`${root}/`)
  const area = computed<Area>(() => inside('/admin') ? 'admin' : inside('/vet') ? 'vet' : inside('/app') || inside('/org') ? 'owner' : 'site')

  const item = (to: string, icon: string, key: string): NavItem => ({ to, icon, label: t(`nav.${key}`) })

  const items = computed<NavItem[]>(() => ({
    site: () => [item('/', 'house', 'home'), item('/directory', 'hospital', 'directory'), item('/lost', 'siren', 'lost'), item('/adopt', 'house-heart', 'adopt'), item('/occasions', 'party-popper', 'occasions'), item('/community', 'users', 'community'), item('/pricing', 'badge-percent', 'pricing')],
    owner: () => [item('/app', 'house', 'home'), item('/app/pets', 'paw-print', 'my_pets'), item('/app/agenda', 'calendar-days', 'agenda'), item('/app/occasions', 'party-popper', 'occasions'), item('/app/requests', 'inbox', 'requests'), item('/directory', 'hospital', 'directory'), item('/community', 'users', 'community')],
    vet: () => [item('/vet', 'layout-dashboard', 'overview'), item('/vet/open', 'key-round', 'open_visit'), item('/directory', 'hospital', 'directory'), item('/community', 'users', 'community')],
    admin: () => [
      item('/admin', 'layout-dashboard', 'overview'),
      ...(can('directory.review') ? [item('/admin/reviews', 'badge-check', 'reviews')] : []),
      ...(can('billing.manage') ? [item('/admin/payments', 'credit-card', 'payments'), item('/admin/orders', 'printer', 'printing')] : []),
      ...(can('community.moderate') || can('emergency.monitor') ? [item('/admin/moderation', 'flag', 'moderation')] : []),
      ...(can('users.manage') ? [item('/admin/users', 'users', 'users')] : []),
      ...(can('messaging.manage') ? [item('/admin/messaging', 'bell', 'messaging')] : []),
      ...(can('reference.manage') || can('content.manage') || can('roles.manage') ? [item('/admin/lists', 'list-checks', 'lists')] : []),
    ],
  })[area.value]())

  /** The raised button in the middle of the phone bar: the one thing people come for. */
  const main = computed<NavItem | null>(() => ({
    site: item('/search', 'search', 'search'),
    owner: item('/app/pets/new', 'plus', 'add'),
    vet: item('/vet/open', 'key-round', 'open_visit'),
    admin: null,
  })[area.value])

  /** Four links fit beside the raised button, five without it. */
  const bar = computed(() => items.value.filter(one => one.to !== main.value?.to).slice(0, main.value ? 4 : 5))

  const roots = ['/', '/app', '/vet', '/admin']
  const isOpen = (to: string) => roots.includes(to) ? path.value === to : inside(to)

  return { area, items, bar, main, isOpen }
}
