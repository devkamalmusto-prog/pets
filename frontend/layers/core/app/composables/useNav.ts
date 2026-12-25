export type Area = 'site' | 'owner' | 'vet' | 'admin'
export interface NavItem { to: string, icon: string, label: string, /** Other parts this link leads to. It stays marked while one of them is open. */ holds?: string[] }

/** Main links of each area. The bar at the top and the bar at the bottom read the same list. */
export function useNav() {
  const route = useRoute()
  const { t } = useI18n()
  const { can } = useSession()

  const path = computed(() => route.path.replace(/^\/en(?=\/|$)/, '') || '/')
  const inside = (root: string) => path.value === root || path.value.startsWith(`${root}/`)
  const area = computed<Area>(() => inside('/admin') ? 'admin' : inside('/vet') ? 'vet' : inside('/app') || inside('/org') ? 'owner' : 'site')

  const item = (to: string, icon: string, key: string): NavItem => ({ to, icon, label: t(`nav.${key}`) })

  const chosen = useSetup().of('menus')
  const menu = (name: 'site' | 'owner' | 'vet') => chosenPlaces(MENU_LINKS[name], chosen.value[name]).map(place => item(place.to, place.icon, place.key))

  const items = computed<NavItem[]>(() => ({
    site: () => menu('site'),
    owner: () => menu('owner'),
    vet: () => menu('vet'),
    admin: () => [
      item('/admin', 'layout-dashboard', 'overview'),
      ...(can('directory.review') ? [item('/admin/reviews', 'badge-check', 'reviews')] : []),
      ...(can('billing.manage') ? [item('/admin/payments', 'credit-card', 'payments'), item('/admin/orders', 'printer', 'printing')] : []),
      ...(can('community.moderate') || can('emergency.monitor') ? [item('/admin/moderation', 'flag', 'moderation')] : []),
      ...(can('users.manage') ? [item('/admin/users', 'users', 'users')] : []),
      // The control center opens messages and lists too, so they need links of their own only without it.
      ...(can('platform.manage')
        ? [{ ...item('/admin/control', 'sliders-horizontal', 'control'), holds: ['/admin/messaging', '/admin/lists'] }]
        : [
            ...(can('messaging.manage') ? [item('/admin/messaging', 'bell', 'messaging')] : []),
            ...(can('reference.manage') || can('content.manage') || can('roles.manage') ? [item('/admin/lists', 'list-checks', 'lists')] : []),
          ]),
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
  const isOpen = ({ to, holds = [] }: NavItem) => roots.includes(to) ? path.value === to : [to, ...holds].some(inside)

  return { area, items, bar, main, isOpen }
}
