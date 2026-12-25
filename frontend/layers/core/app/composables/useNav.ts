import type { WorkAbility } from '#layers/core/shared/types/directory'

export type Area = 'site' | 'owner' | 'vet' | 'desk' | 'admin'
export interface NavItem { to: string, icon: string, label: string, /** Other parts this link leads to. It stays marked while one of them is open. */ holds?: string[] }

/** Addresses outside /app that belong to the signed-in person too. */
const MINE = ['/app', '/org', '/chat', '/desk']

/** The parts of a desk and what a member needs to open each. */
export const DESK_LINKS = [
  ['', 'calendar-check', 'day', 'desk'],
  ['/bookings', 'calendar-days', 'bookings', 'desk'],
  ['/patients', 'paw-print', 'patients', 'desk'],
  ['/bills', 'receipt', 'bills', 'bills'],
  ['/chat', 'message-circle', 'chat', 'chat'],
  ['/services', 'list-checks', 'services', 'settings'],
  ['/report', 'chart-column', 'report', 'bills'],
  ['/settings', 'settings', 'desk_settings', 'settings'],
] as const satisfies [string, string, string, WorkAbility][]

/** What the reader may do at each desk, known once a desk was opened. */
export const useDuties = () => useState<Record<string, WorkAbility[]>>('duties', () => ({}))

/** Main links of each area. The bar at the top and the bar at the bottom read the same list. */
export function useNav() {
  const route = useRoute()
  const { t } = useI18n()
  const { can } = useSession()

  const path = computed(() => route.path.replace(/^\/en(?=\/|$)/, '') || '/')
  /** The desk that is open, from its address. */
  const desk = computed(() => path.value.match(/^\/desk\/([^/]+)/)?.[1])
  const duties = useDuties()
  const inside = (root: string) => path.value === root || path.value.startsWith(`${root}/`)
  const area = computed<Area>(() => inside('/admin') ? 'admin' : inside('/vet') ? 'vet' : desk.value ? 'desk' : MINE.some(inside) ? 'owner' : 'site')

  const item = (to: string, icon: string, key: string): NavItem => ({ to, icon, label: t(`nav.${key}`) })

  const chosen = useSetup().of('menus')
  const menu = (name: 'site' | 'owner' | 'vet') => chosenPlaces(MENU_LINKS[name], chosen.value[name]).map(place => item(place.to, place.icon, place.key))

  const items = computed<NavItem[]>(() => ({
    site: () => menu('site'),
    owner: () => menu('owner'),
    vet: () => menu('vet'),
    desk: () => DESK_LINKS.filter(([, , , ability]) => duties.value[desk.value!]?.includes(ability) ?? true).map(([to, icon, key]) => item(`/desk/${desk.value}${to}`, icon, key)),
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
    desk: duties.value[desk.value!]?.includes('desk') ?? true ? item(`/desk/${desk.value}/bookings/new`, 'calendar-plus', 'book') : null,
    admin: null,
  })[area.value])

  /** Four links fit beside the raised button, five without it. */
  const bar = computed(() => items.value.filter(one => one.to !== main.value?.to).slice(0, main.value ? 4 : 5))

  const roots = ['/', '/app', '/vet', '/admin']
  const isOpen = ({ to, holds = [] }: NavItem) => roots.includes(to) || to === `/desk/${desk.value}` ? path.value === to : [to, ...holds].some(inside)

  return { area, items, bar, main, isOpen }
}
