type Places = Record<string, readonly [to: string, icon: string]>

/** Every page a menu may show. The admin area picks which ones, and in what order. */
export const MENU_LINKS = {
  site: {
    home: ['/', 'house'],
    directory: ['/directory', 'hospital'],
    lost: ['/lost', 'siren'],
    adopt: ['/adopt', 'house-heart'],
    occasions: ['/occasions', 'party-popper'],
    community: ['/community', 'users'],
    pricing: ['/pricing', 'badge-percent'],
    vets: ['/vets', 'stethoscope'],
    search: ['/search', 'search'],
  },
  owner: {
    home: ['/app', 'house'],
    my_pets: ['/app/pets', 'paw-print'],
    agenda: ['/app/agenda', 'calendar-days'],
    occasions: ['/app/occasions', 'party-popper'],
    requests: ['/app/requests', 'inbox'],
    directory: ['/directory', 'hospital'],
    community: ['/community', 'users'],
    orders: ['/app/orders', 'package'],
    billing: ['/app/billing', 'badge-percent'],
    notifications: ['/app/notifications', 'bell'],
  },
  vet: {
    overview: ['/vet', 'layout-dashboard'],
    open_visit: ['/vet/open', 'key-round'],
    directory: ['/directory', 'hospital'],
    community: ['/community', 'users'],
  },
} as const satisfies Record<string, Places>

/** The large doors of the first page. */
export const DOOR_LINKS: Places = {
  vets: ['/vets', 'stethoscope'],
  clinics: ['/directory?kind=clinic', 'hospital'],
  shelters: ['/directory?kind=shelter', 'house-heart'],
  stores: ['/directory?kind=store', 'store'],
  adopt: ['/adopt', 'cat'],
  community: ['/community', 'users'],
  pharmacies: ['/directory?kind=pharmacy', 'pill'],
  grooming: ['/directory?kind=grooming', 'scissors'],
  hotels: ['/directory?kind=hotel', 'bed-single'],
  training: ['/directory?kind=training', 'bone'],
  lost: ['/lost', 'siren'],
  occasions: ['/occasions', 'party-popper'],
}

/** The chosen places with their address and icon. A name this version does not know is left out. */
export const chosenPlaces = (places: Places, keys: string[]) => keys.flatMap(key => places[key] ? [{ key, to: places[key][0], icon: places[key][1] }] : [])
