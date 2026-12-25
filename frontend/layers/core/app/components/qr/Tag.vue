<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { QrLook } from '#layers/core/shared/types/tags'

/** A code in the look its owner gave it, ready for a screen or a printer. */
const props = withDefaults(defineProps<{
  value: string
  look: QrLook
  name: string
  icon?: string
  photo?: Media | null
  /** Shows the code alone, without the shape and the words around it. */
  bare?: boolean
}>(), { icon: 'paw-print' })

const BARE = 112
const { picture: pictureOf } = useSetup()
const id = useId()
const code = computed(() => drawCode(props.value, props.look))
const frame = computed(() => QR_FRAMES[props.look.shape])
const spot = computed(() => props.bare ? [6, 6, 100] as const : frame.value.code)
const sides = computed(() => props.bare ? [BARE, BARE] as const : frame.value.box)
/** Where paper and pictures end. */
const edge = computed(() => props.bare ? `M0 0H${BARE}V${BARE}H0Z` : frame.value.path)
const words = computed(() => props.bare ? [] : placeWords(props.look.caption || props.name, props.look.note, frame.value.words))

const inks = computed(() => inksOf(props.look))
const blended = computed(() => inks.value.length > 1 && props.look.blend !== 'confetti')
const inkPaint = computed(() => blended.value ? `url(#${id}-ink)` : props.look.ink)
const eyePaint = computed(() => props.look.eye ?? inkPaint.value)
const pupilPaint = computed(() => props.look.pupil ?? eyePaint.value)
const paperPaint = computed(() => props.look.paper_2 ? `url(#${id}-paper)` : props.look.paper)
const accentPaint = computed(() => props.look.accent_2 ? `url(#${id}-accent)` : props.look.accent)
/** Direction of a blend, in parts of the side. A ring grows from the middle. */
const ways = { down: [0, 1], across: [1, 0], slant: [1, 1], ring: [0, 0], confetti: [0, 0] } as const

/** The middle of the code, in the units of the drawing. */
const middle = computed(() => {
  const unit = spot.value[2] / code.value.size
  const side = code.value.hole.size * unit
  return { x: spot.value[0] + code.value.hole.from * unit, y: spot.value[1] + code.value.hole.from * unit, side }
})
const srcOf = (media?: Media | null) => media?.thumb_url ?? media?.url ?? null
const isPhoto = computed(() => props.look.center === 'photo' || props.look.center === 'picture')
const picture = computed(() => ({ photo: srcOf(props.photo), picture: srcOf(props.look.picture), brand: pictureOf('mark') } as Partial<Record<QrLook['center'], string | null>>)[props.look.center] ?? null)
const symbol = computed(() => icons[(props.look.center === 'species' ? props.icon : 'paw-print') as IconName] ?? icons['paw-print'])
const ornament = computed(() => props.look.ornament === 'none' ? null : icons[QR_ORNAMENTS[props.look.ornament] as IconName])
</script>

<template>
  <svg
    :viewBox="`0 0 ${sides.join(' ')}`"
    role="img"
    :aria-label="$t('tag.alt', { name })"
  >
    <defs>
      <component
        :is="look.blend === 'ring' ? 'radialGradient' : 'linearGradient'"
        v-if="blended"
        :id="`${id}-ink`"
        gradientUnits="userSpaceOnUse"
        v-bind="look.blend === 'ring'
          ? { cx: code.size / 2, cy: code.size / 2, r: code.size * 0.68 }
          : { x1: 0, y1: 0, x2: ways[look.blend][0] * code.size, y2: ways[look.blend][1] * code.size }"
      >
        <stop
          v-for="(ink, at) in inks"
          :key="at"
          :offset="at / (inks.length - 1)"
          :stop-color="ink"
        />
      </component>
      <linearGradient
        v-if="look.paper_2"
        :id="`${id}-paper`"
        gradientUnits="userSpaceOnUse"
        x1="0"
        y1="0"
        x2="0"
        :y2="sides[1]"
      >
        <stop :stop-color="look.paper" />
        <stop
          offset="1"
          :stop-color="look.paper_2"
        />
      </linearGradient>
      <linearGradient
        v-if="look.accent_2"
        :id="`${id}-accent`"
        gradientUnits="userSpaceOnUse"
        x1="0"
        y1="0"
        :x2="sides[0]"
        :y2="sides[1]"
      >
        <stop :stop-color="look.accent" />
        <stop
          offset="1"
          :stop-color="look.accent_2"
        />
      </linearGradient>
      <clipPath
        v-if="look.backdrop"
        :id="`${id}-edge`"
      >
        <path :d="edge" />
      </clipPath>
      <clipPath
        v-if="picture && isPhoto"
        :id="`${id}-middle`"
      >
        <rect
          :x="middle.x + middle.side * 0.04"
          :y="middle.y + middle.side * 0.04"
          :width="middle.side * 0.92"
          :height="middle.side * 0.92"
          :rx="middle.side * (look.center_edge === 'round' ? 0.46 : 0.18)"
        />
      </clipPath>
    </defs>

    <path
      v-if="!bare && look.line === 'thin'"
      :d="edge"
      :fill="accentPaint"
      :stroke="accentPaint"
      stroke-width="7"
      stroke-linejoin="round"
    />
    <path
      :d="edge"
      :fill="paperPaint"
      :stroke="paperPaint"
      stroke-width="1.5"
      stroke-linejoin="round"
    />
    <template v-if="look.backdrop">
      <image
        :href="look.backdrop.url"
        :width="sides[0]"
        :height="sides[1]"
        preserveAspectRatio="xMidYMid slice"
        :clip-path="`url(#${id}-edge)`"
      />
      <!-- The ground behind the code keeps it readable over any picture. -->
      <rect
        :x="spot[0] - 6"
        :y="spot[1] - 6"
        :width="spot[2] + 12"
        :height="spot[2] + 12"
        :rx="bare ? 0 : 9"
        :fill="paperPaint"
        :fill-opacity="look.veil / 100"
      />
    </template>
    <template v-if="!bare">
      <path
        v-if="look.line === 'thick' || look.line === 'dashed'"
        :d="edge"
        fill="none"
        :stroke="accentPaint"
        :stroke-width="look.line === 'thick' ? 8 : 3.5"
        :stroke-dasharray="look.line === 'dashed' ? '8 7' : undefined"
        stroke-linecap="round"
        stroke-linejoin="round"
      />
      <circle
        v-for="([x, y, radius]) in frame.holes"
        :key="x"
        :cx="x"
        :cy="y"
        :r="radius"
        fill="#fff"
        :stroke="look.accent"
        stroke-width="2.5"
      />
      <component
        :is="ornament"
        v-if="frame.ornament && ornament"
        :x="frame.ornament[0]"
        :y="frame.ornament[1]"
        :size="frame.ornament[2]"
        :color="look.accent"
        :fill="look.accent"
        fill-opacity=".25"
      />
      <text
        v-for="(line, at) in words"
        :key="at"
        :x="line.x"
        :y="line.y"
        :font-size="line.size"
        :fill="look.lettering ?? look.ink"
        :stroke="look.backdrop ? look.paper : 'none'"
        stroke-width="3.5"
        stroke-linejoin="round"
        paint-order="stroke"
        text-anchor="middle"
        font-weight="800"
        direction="auto"
        class="font-sans"
      >{{ line.text }}</text>
    </template>
    <g :transform="`translate(${spot[0]} ${spot[1]}) scale(${spot[2] / code.size})`">
      <path
        v-for="(dots, at) in code.dots"
        :key="at"
        :d="dots"
        :fill="code.pen ? 'none' : code.dots.length > 1 ? inks[at] : inkPaint"
        :stroke="code.pen ? code.dots.length > 1 ? inks[at] : inkPaint : undefined"
        :stroke-width="code.pen?.width"
        :stroke-linecap="code.pen?.cap"
      />
      <path
        :d="code.frames"
        :fill="eyePaint"
        fill-rule="evenodd"
      />
      <path
        :d="code.pupils"
        :fill="pupilPaint"
      />
    </g>
    <template v-if="look.center !== 'none'">
      <image
        v-if="picture"
        :href="picture"
        :x="middle.x + middle.side * 0.04"
        :y="middle.y + middle.side * 0.04"
        :width="middle.side * 0.92"
        :height="middle.side * 0.92"
        :preserveAspectRatio="isPhoto ? 'xMidYMid slice' : 'xMidYMid meet'"
        :clip-path="isPhoto ? `url(#${id}-middle)` : undefined"
      />
      <component
        :is="symbol"
        v-else
        :x="middle.x + middle.side * 0.08"
        :y="middle.y + middle.side * 0.08"
        :size="middle.side * 0.84"
        :color="look.pupil ?? look.eye ?? look.ink"
        stroke-width="2.2"
      />
    </template>
  </svg>
</template>
