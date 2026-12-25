<script setup lang="ts">
/** One measure over time. Move along the line to read any point; the same numbers follow as a table for screen readers. */
const props = defineProps<{ points: { on: string, value: number }[], label: string, format: (value: number) => string, area?: boolean }>()
const { date } = useFormat()

const WIDTH = 720, HEIGHT = 220, PAD = 14
const floor = computed(() => props.area ? 1 : PAD)
const range = computed(() => {
  const values = props.points.map(point => point.value)
  const low = props.area ? 0 : Math.min(...values), high = Math.max(...values)
  const room = (high - low || high || 1) * 0.15
  return { low: props.area ? 0 : Math.max(0, low - room), high: high + room }
})
const spots = computed(() => {
  const times = props.points.map(point => Date.parse(point.on))
  const span = (times.at(-1)! - times[0]!) || 1
  return props.points.map((point, index) => ({
    ...point,
    x: props.points.length === 1 ? WIDTH / 2 : PAD + ((times[index]! - times[0]!) / span) * (WIDTH - PAD * 2),
    y: HEIGHT - floor.value - ((point.value - range.value.low) / (range.value.high - range.value.low)) * (HEIGHT - floor.value - PAD),
  }))
})
const line = computed(() => spots.value.map((spot, index) => `${index ? 'L' : 'M'}${spot.x.toFixed(1)} ${spot.y.toFixed(1)}`).join(''))

const at = ref<number | null>(null)
const shown = computed(() => spots.value[at.value ?? spots.value.length - 1])
const box = useTemplateRef('box')
function follow(event: PointerEvent) {
  const { left, width } = box.value!.getBoundingClientRect()
  const x = ((event.clientX - left) / width) * WIDTH
  at.value = spots.value.reduce((best, spot, index) => Math.abs(spot.x - x) < Math.abs(spots.value[best]!.x - x) ? index : best, 0)
}
const move = (by: number) => at.value = Math.min(spots.value.length - 1, Math.max(0, (at.value ?? spots.value.length - 1) + by))
</script>

<template>
  <figure
    v-if="shown"
    class="flex flex-col gap-2 rounded-tile bg-page p-4"
  >
    <figcaption class="flex items-baseline justify-between gap-3">
      <span class="font-bold">{{ label }}</span>
      <span class="text-mute"><b class="text-xl text-ink tabular-nums">{{ format(shown.value) }}</b> · {{ date(shown.on, 'medium') }}</span>
    </figcaption>
    <!-- Time runs left to right in both languages, as on every chart. -->
    <div
      ref="box"
      dir="ltr"
      class="relative h-40 touch-pan-y outline-offset-4"
      tabindex="0"
      role="img"
      :aria-label="`${label}: ${format(shown.value)}`"
      @pointermove="follow"
      @pointerdown="follow"
      @pointerleave="at = null"
      @keydown.left.prevent="move(-1)"
      @keydown.right.prevent="move(1)"
    >
      <svg
        :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
        preserveAspectRatio="none"
        class="size-full overflow-visible text-brand"
        aria-hidden="true"
      >
        <path
          v-for="part in 3"
          :key="part"
          :d="`M0 ${(HEIGHT / 3) * part - 1}H${WIDTH}`"
          class="stroke-line"
          vector-effect="non-scaling-stroke"
        />
        <path
          v-if="area && spots.length > 1"
          :d="`${line}L${spots.at(-1)!.x} ${HEIGHT}L${spots[0]!.x} ${HEIGHT}Z`"
          fill="currentColor"
          fill-opacity=".1"
        />
        <path
          :d="line"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linejoin="round"
          stroke-linecap="round"
          vector-effect="non-scaling-stroke"
        />
        <path
          v-if="at !== null"
          :d="`M${shown.x} 0V${HEIGHT}`"
          stroke="currentColor"
          stroke-opacity=".35"
          vector-effect="non-scaling-stroke"
        />
      </svg>
      <span
        class="pointer-events-none absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand ring-2 ring-page"
        :style="{ left: `${(shown.x / WIDTH) * 100}%`, top: `${(shown.y / HEIGHT) * 100}%` }"
      />
    </div>
    <div
      class="flex justify-between text-sm text-mute"
      dir="ltr"
    >
      <bdi>{{ date(points[0]!.on, 'medium') }}</bdi>
      <bdi v-if="points.length > 1">{{ date(points.at(-1)!.on, 'medium') }}</bdi>
    </div>
    <table class="sr-only">
      <caption>{{ label }}</caption>
      <tbody>
        <tr
          v-for="point in points"
          :key="point.on"
        >
          <th scope="row">
            {{ date(point.on) }}
          </th>
          <td>{{ format(point.value) }}</td>
        </tr>
      </tbody>
    </table>
  </figure>
</template>
