<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { Pet } from '#layers/core/shared/types/pets'
import type { QrDesign, QrLook } from '#layers/core/shared/types/tags'

/** Every part of a look: its shape, dots, colours, pictures and words. The code is drawn again with every touch. */
const { colors, plain } = useQrColors()
const props = defineProps<{ pet: Pet, design?: QrDesign }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()

/** The form keeps the ids of the pictures, the drawing needs the pictures themselves. */
const pictures = reactive({ picture: props.design?.look.picture ?? null, backdrop: props.design?.look.backdrop ?? null })
const form = useForm({
  to: () => props.design ? ownerApi.design(props.pet.id, props.design.id) : ownerApi.addDesign(props.pet.id),
  method: props.design ? 'put' : 'post',
  initial: () => {
    const { picture, backdrop, caption, note, ...look } = { ...plain.value, ...props.design?.look }
    return { name: props.design?.name ?? t('tag.shape.card'), ...look, caption: caption ?? '', note: note ?? '', picture_id: picture?.id ?? null, backdrop_id: backdrop?.id ?? null }
  },
  required: ['name', 'ink', 'paper', 'accent'],
})
const { values } = form
const look = computed<QrLook>(() => ({ ...values, caption: values.caption || null, note: values.note || null, ...pictures }))
const readable = computed(() => isReadable(look.value))

const TABS = [['shape', 'id-card'], ['dots', 'qr-code'], ['colors', 'palette'], ['picture', 'image'], ['words', 'type']] as const
const tab = useTab(() => TABS.map(([key]) => key), 'part')
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`tag.tab.${key}`) })))

/** Every option is drawn with the choices made so far, so what you tap is what you get. */
const PARTS = { shape: Object.keys(QR_SHAPES), dots: QR_DOTS, corners: QR_CORNERS, pupils: QR_PUPILS }
type Part = keyof typeof PARTS
const options = (part: Part) => PARTS[part].map(value => ({ value, look: { ...look.value, [part]: value } as QrLook }))
const names = (part: Part) => Object.fromEntries(PARTS[part].map(one => [one, t(`tag.${part}.${one}`)]))
const words = <K extends string>(group: string, icons: Record<K, string>) => choicesOf(icons, key => t(`tag.${group}.${key}`))
const centers = computed(() => words('center', { ...QR_CENTERS, species: props.pet.species.icon }).filter(({ value }) => value !== 'photo' || props.pet.photo))

function pickShape(shape: string) {
  // A look keeps the name of its shape until the owner writes another.
  const known = names('shape')
  if (Object.values(known).includes(values.name)) form.change('name', known[shape])
  form.change('shape', shape)
}

const dress = (part: Partial<QrLook>) => Object.entries(part).forEach(([name, value]) => form.change(name, value))
const paint = (colors: QrPaint) => dress({ ...colors, ink_3: null, ink_4: null, eye: null, pupil: null, paper_2: null, accent_2: null, lettering: null })
const isPainted = (one: QrPaint) => (['ink', 'ink_2', 'paper', 'accent'] as const).every(name => values[name] === one[name])
const many = computed(() => inksOf(look.value).length > 1)
/** Dark colours are judged against the ground, so a new ground asks about them again. */
watch(() => [values.paper, values.paper_2, values.backdrop_id, values.veil], () => {
  for (const name of ['ink', 'ink_2', 'ink_3', 'ink_4', 'eye', 'pupil'] as const) if (values[name]) form.change(name, values[name])
})

function show(place: 'picture' | 'backdrop', media: Media | null) {
  pictures[place] = media
  form.change(`${place}_id`, media?.id ?? null)
}
watch(() => values.center, center => form.require('picture_id', center === 'picture'), { immediate: true })

async function save() {
  if (await form.submit({ title: t('tag.save_ask', { name: values.name }), body: t('tag.save_body'), yes: t('common.yes_save'), icon: 'palette' })) emit('saved')
}
</script>

<template>
  <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.75fr)]">
    <div class="sticky top-2 z-2 flex h-64 flex-col items-center gap-3 rounded-panel bg-well p-3 lg:top-24 lg:h-[30rem] lg:p-6">
      <QrTag
        :value="pet.qr.url"
        :look="look"
        :name="pet.name"
        :icon="pet.species.icon"
        :photo="pet.photo"
        class="min-h-0 w-full flex-1"
      />
      <div class="flex flex-wrap items-center justify-center gap-2">
        <UiTag
          :tone="readable ? 'mint' : 'red'"
          :icon="readable ? 'scan-line' : 'circle-alert'"
          aria-live="polite"
        >
          {{ $t(readable ? 'tag.readable' : 'tag.unreadable') }}
        </UiTag>
        <UiButton
          size="sm"
          tone="line"
          icon="shuffle"
          @click="dress(surpriseLook(colors))"
        >
          {{ $t('tag.surprise') }}
        </UiButton>
      </div>
    </div>
    <UiPanel>
      <!-- On a phone the tabs stay under the drawing, so another part is always one tap away. -->
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('tag.title')"
        class="sticky top-[17rem] z-2 bg-card lg:relative lg:top-0"
      />
      <UiForm
        :form="form"
        @submit="save"
      >
        <template v-if="tab === 'shape'">
          <TagOptions
            :label="$t('tag.tab.shape')"
            :options="options('shape')"
            :chosen="values.shape"
            :pet="pet"
            :names="names('shape')"
            @pick="pickShape"
          />
          <UiChoice
            name="line"
            small
            :columns="2"
            :wide="4"
            :label="$t('tag.line_label')"
            :choices="words('line', QR_LINES)"
          />
          <UiChoice
            v-if="QR_FRAMES[values.shape].ornament"
            name="ornament"
            small
            :columns="3"
            :wide="6"
            :label="$t('tag.ornament_label')"
            :choices="words('ornament', QR_ORNAMENTS)"
          />
        </template>
        <template v-else-if="tab === 'dots'">
          <TagOptions
            v-for="part in (['dots', 'corners', 'pupils'] as const)"
            :key="part"
            bare
            :label="$t(`tag.${part}_label`)"
            :options="options(part)"
            :chosen="values[part]"
            :pet="pet"
            :names="names(part)"
            @pick="form.change(part, $event)"
          />
        </template>
        <template v-else-if="tab === 'colors'">
          <div
            role="group"
            :aria-label="$t('tag.palettes')"
            class="grid grid-cols-5 gap-2.5"
          >
            <button
              v-for="one in colors"
              :key="`${one.ink}${one.ink_2}`"
              type="button"
              :aria-label="[one.ink, one.ink_2].filter(Boolean).join(' ')"
              :aria-pressed="isPainted(one)"
              class="flex h-16 items-center justify-center rounded-[18px] aria-pressed:outline-3 aria-pressed:outline-offset-2 aria-pressed:outline-brand"
              :style="{ background: one.paper, boxShadow: `inset 0 0 0 5px ${one.accent}` }"
              @click="paint(one)"
            >
              <UiIcon
                name="paw-print"
                :size="one.ink_2 ? 26 : 34"
                :style="{ color: one.ink }"
              />
              <UiIcon
                v-if="one.ink_2"
                name="paw-print"
                :size="26"
                :style="{ color: one.ink_2 }"
              />
            </button>
          </div>
          <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 xl:grid-cols-4">
            <UiColor
              name="ink"
              :label="$t('tag.ink')"
            />
            <UiColor
              v-for="n in ([2, 3, 4] as const)"
              :key="n"
              :name="`ink_${n}`"
              :label="$t('tag.ink_n', { n })"
              :none="$t('tag.none')"
            />
          </div>
          <UiChoice
            v-if="many"
            name="blend"
            small
            :columns="2"
            :wide="5"
            :label="$t('tag.blend_label')"
            :choices="words('blend', QR_BLENDS)"
          />
          <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 xl:grid-cols-3">
            <UiColor
              name="eye"
              :label="$t('tag.eye')"
              :none="$t('tag.as_code')"
            />
            <UiColor
              name="pupil"
              :label="$t('tag.pupil')"
              :none="$t('tag.as_corners')"
            />
            <UiColor
              name="lettering"
              :label="$t('tag.lettering')"
              :none="$t('tag.as_code')"
            />
            <UiColor
              name="paper"
              :label="$t('tag.paper')"
            />
            <UiColor
              name="paper_2"
              :label="$t('tag.paper_2')"
              :none="$t('tag.none')"
            />
            <UiColor
              name="accent"
              :label="$t('tag.accent')"
            />
            <UiColor
              name="accent_2"
              :label="$t('tag.accent_2')"
              :none="$t('tag.none')"
            />
          </div>
        </template>
        <template v-else-if="tab === 'picture'">
          <UiChoice
            name="center"
            :columns="3"
            :wide="6"
            :label="$t('tag.center_label')"
            :choices="centers"
          />
          <UiPhoto
            v-if="values.center === 'picture'"
            name="picture_id"
            collection="design"
            icon="image"
            :current="pictures.picture"
            :label="$t('tag.picture')"
            @picked="show('picture', $event)"
          />
          <div
            v-if="values.center !== 'none'"
            class="grid gap-x-4 gap-y-1.5 md:grid-cols-2"
          >
            <UiChoice
              name="center_size"
              small
              :columns="3"
              :label="$t('tag.size_label')"
              :choices="words('size', { small: 'minus', medium: 'circle-dot', large: 'plus' })"
            />
            <UiChoice
              v-if="values.center === 'photo' || values.center === 'picture'"
              name="center_edge"
              small
              :columns="2"
              :label="$t('tag.edge_label')"
              :choices="words('edge', { round: 'circle-dot', soft: 'square' })"
            />
          </div>
          <UiPhoto
            name="backdrop_id"
            collection="design"
            icon="image"
            wide
            :current="pictures.backdrop"
            :label="$t('tag.backdrop')"
            :hint="$t('tag.backdrop_hint')"
            @picked="show('backdrop', $event)"
          />
          <div class="flex">
            <UiButton
              v-if="pet.photo && values.backdrop_id !== pet.photo.id"
              tone="soft"
              icon="camera"
              @click="show('backdrop', pet.photo)"
            >
              {{ $t('tag.use_photo', { name: pet.name }) }}
            </UiButton>
          </div>
          <UiChoice
            v-if="values.backdrop_id"
            :model-value="String(values.veil)"
            small
            :columns="4"
            :label="$t('tag.veil_label')"
            :choices="QR_VEILS.map(one => ({ value: String(one), label: $t('unit.percent', { n: one }), icon: 'qr-code' }))"
            @update:model-value="$event && form.change('veil', Number($event))"
          />
        </template>
        <div
          v-else
          class="grid gap-x-4 gap-y-1.5 md:grid-cols-2"
        >
          <UiText
            name="caption"
            icon="type"
            :length="40"
            :label="$t('tag.caption')"
            :placeholder="pet.name"
            :hint="$t('tag.caption_hint')"
          />
          <UiText
            name="note"
            icon="phone"
            :length="40"
            :label="$t('tag.note')"
            :hint="$t('tag.note_hint')"
          />
          <UiText
            name="name"
            icon="tag"
            :length="60"
            :label="$t('tag.name')"
          />
        </div>
        <UiActions
          icon="check"
          :ready="form.ready.value && readable"
          :busy="form.busy.value"
          :label="$t('tag.keep')"
        />
      </UiForm>
    </UiPanel>
  </div>
</template>
