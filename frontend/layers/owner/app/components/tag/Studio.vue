<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'
import type { QrDesign, QrLook } from '#layers/core/shared/types/tags'

/** The look of a code, drawn again with every touch. */
const { colors, plain } = useQrColors()
const props = defineProps<{ pet: Pet, design?: QrDesign }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const form = useForm({
  to: () => props.design ? ownerApi.design(props.pet.id, props.design.id) : ownerApi.addDesign(props.pet.id),
  method: props.design ? 'put' : 'post',
  initial: () => ({ name: props.design?.name ?? t('tag.shape.card'), ...plain.value, ...props.design?.look, caption: props.design?.look.caption ?? '' }),
  required: ['name', 'ink', 'paper', 'accent'],
})
const { values } = form
const look = computed<QrLook>(() => ({ ...values, caption: values.caption || null }))

const TABS = [['shape', 'id-card'], ['dots', 'qr-code'], ['colors', 'palette'], ['words', 'type']] as const
const tab = useTab(() => TABS.map(([key]) => key), 'part')
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`tag.tab.${key}`) })))

const centers = computed(() => Object.entries(QR_CENTERS)
  .filter(([value]) => value !== 'photo' || props.pet.photo)
  .map(([value, icon]) => ({ value, label: t(`tag.center.${value}`), icon: value === 'species' ? props.pet.species.icon : icon })))
/** Every option is drawn with the choices made so far, so what you tap is what you get. */
const options = computed(() => ({
  shape: (Object.keys(QR_SHAPES) as QrLook['shape'][]).map(shape => ({ value: shape, look: { ...look.value, shape } })),
  dots: QR_DOTS.map(dots => ({ value: dots, look: { ...look.value, dots } })),
  corners: QR_CORNERS.map(corners => ({ value: corners, look: { ...look.value, corners } })),
}))

const names = computed(() => ({
  shape: Object.fromEntries(Object.keys(QR_SHAPES).map(one => [one, t(`tag.shape.${one}`)])),
  dots: Object.fromEntries(QR_DOTS.map(one => [one, t(`tag.dots.${one}`)])),
  corners: Object.fromEntries(QR_CORNERS.map(one => [one, t(`tag.corners.${one}`)])),
}))

function pickShape(shape: string) {
  // A look keeps the name of its shape until the owner writes another.
  if (Object.values(names.value.shape).includes(values.name)) form.change('name', names.value.shape[shape])
  form.change('shape', shape)
}
/** Ink is judged against its paper, so a new paper asks about the ink again. */
watch(() => values.paper, () => form.change('ink', values.ink))
function paint(colors: Pick<QrLook, 'ink' | 'paper' | 'accent'>) {
  Object.entries(colors).forEach(([name, color]) => form.change(name, color))
}

async function save() {
  if (await form.submit({ title: t('tag.save_ask', { name: values.name }), body: t('tag.save_body'), yes: t('common.yes_save'), icon: 'palette' })) emit('saved')
}
</script>

<template>
  <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.35fr)]">
    <div class="sticky top-2 z-2 grid h-56 place-items-center rounded-panel bg-well p-4 lg:top-24 lg:h-[27rem] lg:p-8">
      <QrTag
        :value="pet.qr.url"
        :look="look"
        :name="pet.name"
        :icon="pet.species.icon"
        :photo="pet.photo"
        class="max-h-48 w-full lg:max-h-[23rem]"
      />
    </div>
    <UiPanel>
      <UiTabs
        v-model="tab"
        :tabs="tabs"
        :label="$t('tag.title')"
      />
      <UiForm
        :form="form"
        @submit="save"
      >
        <TagOptions
          v-if="tab === 'shape'"
          :label="$t('tag.tab.shape')"
          :options="options.shape"
          :chosen="values.shape"
          :pet="pet"
          :names="names.shape"
          @pick="pickShape"
        />
        <template v-else-if="tab === 'dots'">
          <TagOptions
            bare
            :label="$t('tag.tab.dots')"
            :options="options.dots"
            :chosen="values.dots"
            :pet="pet"
            :names="names.dots"
            @pick="form.change('dots', $event)"
          />
          <TagOptions
            bare
            :label="$t('tag.corners_label')"
            :options="options.corners"
            :chosen="values.corners"
            :pet="pet"
            :names="names.corners"
            @pick="form.change('corners', $event)"
          />
        </template>
        <template v-else-if="tab === 'colors'">
          <div
            role="group"
            :aria-label="$t('tag.palettes')"
            class="grid grid-cols-3 gap-2.5 sm:grid-cols-6"
          >
            <button
              v-for="pair in colors"
              :key="pair.ink"
              type="button"
              :aria-label="pair.ink"
              :aria-pressed="values.ink === pair.ink && values.paper === pair.paper && values.accent === pair.accent"
              class="grid h-18 place-items-center rounded-2xl aria-pressed:outline-3 aria-pressed:outline-offset-3 aria-pressed:outline-brand"
              :style="{ background: pair.paper, boxShadow: `inset 0 0 0 5px ${pair.accent}` }"
              @click="paint(pair)"
            >
              <UiIcon
                name="paw-print"
                :size="34"
                :style="{ color: pair.ink }"
              />
            </button>
          </div>
          <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-3">
            <UiColor
              v-for="name in ['ink', 'paper', 'accent']"
              :key="name"
              :name="name"
              :label="$t(`tag.${name}`)"
            />
          </div>
        </template>
        <template v-else>
          <UiChoice
            name="center"
            :columns="3"
            :wide="5"
            :label="$t('tag.center_label')"
            :choices="centers"
          />
          <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
            <UiText
              name="caption"
              icon="type"
              :length="40"
              :label="$t('tag.caption')"
              :placeholder="pet.name"
              :hint="$t('tag.caption_hint')"
            />
            <UiText
              name="name"
              icon="tag"
              :length="60"
              :label="$t('tag.name')"
            />
          </div>
        </template>
        <UiActions
          icon="check"
          :ready="form.ready.value"
          :busy="form.busy.value"
          :label="$t('tag.keep')"
        />
      </UiForm>
    </UiPanel>
  </div>
</template>
