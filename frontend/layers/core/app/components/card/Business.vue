<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'

/** The card of a person, a doctor, a place or a host: to show, print, save as a picture or add to a phone's contacts. */
const props = defineProps<{
  name: string
  title: string
  /** Address of the public page, opened by the code. */
  path: string
  icon: string
  media?: Media | null
  phone?: string | null
  email?: string | null
  area?: string | null
  /** A short proof, such as a checked license. */
  proof?: string | null
}>()
const { siteUrl } = useRuntimeConfig().public
const { brand } = useSetup()
const { plain } = useQrColors()
const share = useShare()
const { explain } = useToast()
const id = useId()
const url = computed(() => new URL(props.path, siteUrl).href)
const lines = computed(() => [
  { icon: 'phone', text: props.phone, ltr: true },
  { icon: 'mail', text: props.email, ltr: true },
  { icon: 'map-pin', text: props.area },
].filter(line => line.text) as { icon: IconName, text: string, ltr?: boolean }[])
const title = computed(() => fitWords(props.name, [0, 0, 520, 54, 2]))
const first = computed(() => title.value.lines.length > 1 ? 92 : 128)
const { locale } = useI18n()
/** The words sit on the side where reading starts. */
const rtl = computed(() => locale.value === 'ar')
const x = (from: number, width = 0) => rtl.value ? 1000 - from - width : from
const drawing = useTemplateRef<SVGSVGElement>('drawing')
const save = () => saveTag(drawing.value!, props.name).catch(explain)
const print = () => window.print()
</script>

<template>
  <div class="flex flex-col items-center gap-5">
    <svg
      ref="drawing"
      viewBox="0 0 1000 580"
      class="w-full max-w-2xl rounded-panel shadow-pop print:max-w-[90mm] print:shadow-none"
      role="img"
      :aria-label="$t('card_of.alt', { name })"
    >
      <rect
        width="1000"
        height="580"
        rx="44"
        :fill="plain.ink"
      />
      <path
        d="M0 430C190 330 330 520 540 450S850 300 1000 380V580H0Z"
        fill="#fff"
        fill-opacity=".07"
      />
      <path
        d="M0 510C210 430 400 580 610 520S890 430 1000 470V580H0Z"
        fill="#fff"
        fill-opacity=".08"
      />
      <clipPath :id="id">
        <rect
          :x="x(56, 168)"
          y="56"
          width="168"
          height="168"
          rx="40"
        />
      </clipPath>
      <rect
        :x="x(56, 168)"
        y="56"
        width="168"
        height="168"
        rx="40"
        fill="#fff"
      />
      <image
        v-if="media"
        :href="media.thumb_url ?? media.url"
        :x="x(56, 168)"
        y="56"
        width="168"
        height="168"
        preserveAspectRatio="xMidYMid slice"
        :clip-path="`url(#${id})`"
      />
      <component
        :is="icons[icon as IconName] ?? icons['paw-print']"
        v-else
        :x="x(88, 104)"
        y="88"
        :size="104"
        :color="plain.ink"
      />
      <g
        :text-anchor="'start'"
        :direction="rtl ? 'rtl' : 'ltr'"
        fill="#fff"
      >
        <text
          v-for="(line, index) in title.lines"
          :key="index"
          :x="x(256)"
          :y="first + index * title.size * 1.25"
          :font-size="title.size"
          font-weight="800"
        >{{ line }}</text>
        <text
          :x="x(256)"
          :y="first + (title.lines.length - 1) * title.size * 1.25 + 54"
          font-size="32"
          fill-opacity=".86"
        >{{ props.title }}</text>
      </g>
      <g v-if="proof">
        <rect
          :x="x(56, 40 + proof.length * 17 + 44)"
          y="256"
          :width="40 + proof.length * 17 + 44"
          height="54"
          rx="27"
          :fill="plain.accent"
        />
        <component
          :is="icons['badge-check']"
          :x="x(74, 30)"
          y="268"
          :size="30"
          color="#fff"
        />
        <text
          :x="x(116)"
          y="293"
          font-size="27"
          font-weight="700"
          fill="#fff"
          :direction="rtl ? 'rtl' : 'ltr'"
        >{{ proof }}</text>
      </g>
      <g
        v-for="(line, index) in lines"
        :key="line.icon"
      >
        <component
          :is="icons[line.icon]"
          :x="x(60, 38)"
          :y="352 + index * 62"
          :size="38"
          :color="plain.accent"
        />
        <text
          :x="x(116)"
          :y="382 + index * 62"
          font-size="31"
          font-weight="700"
          fill="#fff"
          :direction="line.ltr ? 'ltr' : rtl ? 'rtl' : 'ltr'"
          :text-anchor="line.ltr && rtl ? 'end' : 'start'"
        >{{ line.text }}</text>
      </g>
      <rect
        :x="x(700, 244)"
        y="250"
        width="244"
        height="244"
        rx="30"
        :fill="plain.paper"
      />
      <QrTag
        bare
        :value="url"
        :look="{ ...plain, center: media ? 'photo' : 'paw' }"
        :photo="media"
        :name="name"
        :x="x(712, 220)"
        y="262"
        width="220"
        height="220"
      />
      <text
        :x="x(700, 244) + 122"
        y="534"
        font-size="26"
        font-weight="700"
        fill="#fff"
        fill-opacity=".86"
        text-anchor="middle"
      >{{ brand }}</text>
    </svg>
    <div class="no-print flex flex-wrap justify-center gap-2">
      <UiButton
        icon="contact"
        @click="saveContact({ name, title: props.title, phone, email, area, url })"
      >
        {{ $t('card_of.contact') }}
      </UiButton>
      <UiButton
        tone="soft"
        icon="download"
        @click="save"
      >
        {{ $t('card_of.save') }}
      </UiButton>
      <UiButton
        tone="soft"
        icon="share-2"
        @click="share(name, url)"
      >
        {{ $t('common.share') }}
      </UiButton>
      <UiButton
        tone="soft"
        icon="printer"
        @click="print"
      >
        {{ $t('common.print') }}
      </UiButton>
    </div>
  </div>
</template>
