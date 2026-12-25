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

const { picture: pictureOf } = useSetup()
const id = useId()
const code = computed(() => drawCode(props.value, props.look))
const frame = computed(() => QR_FRAMES[props.look.shape])
const spot = computed(() => props.bare ? [0, 0, 100] as const : frame.value.code)
const view = computed(() => props.bare ? '-6 -6 112 112' : `0 0 ${frame.value.box.join(' ')}`)
const words = computed(() => fitWords(props.look.caption || props.name, frame.value.words))

/** The middle of the code, in the units of the drawing. */
const middle = computed(() => {
  const unit = spot.value[2] / code.value.size
  const side = code.value.hole.size * unit
  return { x: spot.value[0] + code.value.hole.from * unit, y: spot.value[1] + code.value.hole.from * unit, side }
})
const picture = computed(() => props.look.center === 'photo' ? props.photo?.thumb_url ?? props.photo?.url : props.look.center === 'brand' ? pictureOf('mark') : null)
const symbol = computed(() => icons[(props.look.center === 'species' ? props.icon : 'paw-print') as IconName] ?? icons['paw-print'])
const paw = icons['paw-print']
</script>

<template>
  <svg
    :viewBox="view"
    role="img"
    :aria-label="$t('tag.alt', { name })"
  >
    <template v-if="!bare">
      <path
        :d="frame.path"
        :fill="look.accent"
        :stroke="look.accent"
        stroke-width="7"
        stroke-linejoin="round"
      />
      <path
        :d="frame.path"
        :fill="look.paper"
        :stroke="look.paper"
        stroke-width="1.5"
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
        :is="paw"
        v-if="frame.paw"
        :x="frame.paw[0]"
        :y="frame.paw[1]"
        :size="frame.paw[2]"
        :color="look.accent"
        :fill="look.accent"
        fill-opacity=".25"
      />
      <text
        text-anchor="middle"
        :fill="look.ink"
        :font-size="words.size"
        font-weight="800"
        direction="auto"
        class="font-sans"
      >
        <tspan
          v-for="(line, index) in words.lines"
          :key="index"
          :x="frame.words[0]"
          :y="frame.words[1] + (index - (frame.words[4] > 1 ? (words.lines.length - 1) / 2 : 0)) * words.size * 1.25 + (frame.words[4] > 1 ? words.size * 0.3 : 0)"
        >{{ line }}</tspan>
      </text>
    </template>
    <rect
      v-else
      x="-6"
      y="-6"
      width="112"
      height="112"
      :fill="look.paper"
    />
    <g :transform="`translate(${spot[0]} ${spot[1]}) scale(${spot[2] / code.size})`">
      <path
        :d="code.dots"
        :fill="code.pen ? 'none' : look.ink"
        :stroke="code.pen ? look.ink : undefined"
        :stroke-width="code.pen?.width"
        :stroke-linecap="code.pen?.cap"
      />
      <path
        :d="code.frames"
        :fill="look.ink"
        fill-rule="evenodd"
      />
      <path
        :d="code.hearts"
        :fill="look.ink"
      />
    </g>
    <template v-if="look.center !== 'none'">
      <template v-if="picture">
        <clipPath :id="id">
          <circle
            :cx="middle.x + middle.side / 2"
            :cy="middle.y + middle.side / 2"
            :r="middle.side * 0.46"
          />
        </clipPath>
        <image
          :href="picture"
          :x="middle.x + middle.side * 0.04"
          :y="middle.y + middle.side * 0.04"
          :width="middle.side * 0.92"
          :height="middle.side * 0.92"
          :preserveAspectRatio="look.center === 'photo' ? 'xMidYMid slice' : 'xMidYMid meet'"
          :clip-path="look.center === 'photo' ? `url(#${id})` : undefined"
        />
      </template>
      <component
        :is="symbol"
        v-else
        :x="middle.x + middle.side * 0.08"
        :y="middle.y + middle.side * 0.08"
        :size="middle.side * 0.84"
        :color="look.ink"
        stroke-width="2.2"
      />
    </template>
  </svg>
</template>
