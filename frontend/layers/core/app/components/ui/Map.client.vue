<script setup lang="ts">
import type * as Leaflet from 'leaflet'
import type { GeoPoint } from '#layers/core/shared/types/api'

export interface MapPin extends GeoPoint { id: string, label: string, tone?: 'brand' | 'red' | 'mint', to?: string }

const TONES = { brand: 'brand', red: 'red', mint: 'mint-ink' }

const props = defineProps<{ pins?: MapPin[], pick?: boolean, center?: GeoPoint | null }>()
const point = defineModel<GeoPoint | null>()
const box = useTemplateRef('box')
/** Where a map opens when nothing else is known, and where its pictures come from. */
const home = useSetup().of('map')
const localePath = useLocalePath()

let library: typeof Leaflet
let map: Leaflet.Map | undefined
let layer: Leaflet.LayerGroup

const marker = (at: GeoPoint, tone: keyof typeof TONES, label: string) => library.marker([at.lat, at.lng], {
  title: label,
  alt: label,
  icon: library.divIcon({
    className: '',
    iconSize: [40, 48],
    iconAnchor: [20, 46],
    html: `<svg width="40" height="48" viewBox="0 0 40 48"><path d="M20 47C20 47 37 31 37 18.500A17 17 0 0 0 3 18.500C3 31 20 47 20 47Z" style="fill:var(--color-${TONES[tone]})" stroke="#fff" stroke-width="2.500"/><circle cx="20" cy="18.500" r="7" fill="#fff"/></svg>`,
  }),
})

function draw() {
  if (!map) return
  layer.clearLayers()
  for (const pin of props.pins ?? []) {
    const shown = marker(pin, pin.tone ?? 'brand', pin.label).addTo(layer)
    if (pin.to) shown.on('click', () => navigateTo(localePath(pin.to!)))
    else shown.bindTooltip(document.createTextNode(pin.label) as unknown as HTMLElement)
  }
  if (point.value) marker(point.value, 'brand', '').addTo(layer)
}

function frame() {
  const seen = [...(props.pins ?? []), ...(point.value ? [point.value] : [])]
  if (seen.length > 1) map?.fitBounds(library.latLngBounds(seen.map(at => [at.lat, at.lng])), { padding: [48, 48], maxZoom: 14 })
  else {
    const at = seen[0] ?? props.center
    map?.setView([(at ?? home.value.center).lat, (at ?? home.value.center).lng], seen[0] ? 14 : at ? 11 : home.value.zoom)
  }
}

onMounted(async () => {
  const [module] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')])
  if (!box.value) return
  library = module.default ?? module
  map = library.map(box.value, { scrollWheelZoom: false })
  map.attributionControl.setPrefix(false)
  library.tileLayer(home.value.tiles, { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map)
  layer = library.layerGroup().addTo(map)
  if (props.pick) {
    map.on('click', ({ latlng }) => point.value = { lat: Number(latlng.lat.toFixed(6)), lng: Number(latlng.lng.toFixed(6)) })
  }
  frame()
  draw()
})

watch(() => props.pins, () => {
  draw()
  frame()
})
watch(() => props.center, () => !point.value && frame())
watch(point, (now, before) => {
  draw()
  if (now && !before) frame()
})
onBeforeUnmount(() => map?.remove())
</script>

<template>
  <div
    ref="box"
    class="isolate z-0 min-h-64 w-full overflow-hidden rounded-tile bg-well"
    role="application"
    :aria-label="$t('common.map')"
  />
</template>
