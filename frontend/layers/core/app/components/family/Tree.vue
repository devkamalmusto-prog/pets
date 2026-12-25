<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { FamilyChart, FamilyNode } from '#layers/core/shared/types/family'
import type { Gender } from '#layers/core/shared/types/pets'

/**
 * A family as a tree: grandparents on top, the pet in the middle, its children below.
 * In a narrow place three generations fit, and choosing a relative climbs from there.
 */
const props = defineProps<{
  chart: FamilyChart
  pet: { id: string, name: string, photo: Media | null, gender: Gender | null, birth_date: string | null, icon: string }
  /** The owner may fill the empty places. */
  editable?: boolean
  pending?: string[]
}>()
const chosen = defineModel<string | null>('chosen', { default: null })
const { t } = useI18n()

const ROWS = 3
/** Whose family is on screen: "" is the pet, "s" its father, and so on. */
const root = ref('')
const self = computed<FamilyNode>(() => ({
  id: props.pet.id, name: props.pet.name, photo: props.pet.photo, gender: props.pet.gender, written: false, mine: true, breed: null,
  birth_year: props.pet.birth_date ? Number(props.pet.birth_date.slice(0, 4)) : null, slug: null, status: null, note: null,
}))
const nodeAt = (path: string): FamilyNode | null => path === '' ? self.value : props.chart.ancestors[path] ?? null
const roleOf = (path: string) => path === '' ? t('family.self') : t(`family.role.${path.length > 2 ? (path.endsWith('s') ? 'great_s' : 'great_d') : path}`)
const known = (start: string) => Object.keys(props.chart.ancestors).some(path => path !== start && path.startsWith(start))

/** Places of one generation above the root, the father's side first. */
const placesOf = (up: number): string[] => up === 0 ? [root.value] : placesOf(up - 1).flatMap(path => [`${path}s`, `${path}d`])
const rows = computed(() => Array.from({ length: ROWS + 1 }, (_, up) => up)
  .filter(up => root.value.length + up <= ROWS)
  // A generation shows when someone in it is known, and one empty generation more for the owner to fill.
  .filter(up => up <= 1 || placesOf(up).some(path => nodeAt(path)) || (props.editable && placesOf(up - 1).some(path => nodeAt(path))))
  .map(up => ({ up, places: placesOf(up) })).reverse())

const canFill = (path: string) => !!props.editable && !props.pending?.includes(path) && (path.length === 1 || !!nodeAt(path.slice(0, -1)))
const lineTo = (index: number, count: number) => {
  const child = (index + 0.5) * 100 / count
  const parents = [child - 25 / count, child + 25 / count]
  return parents.map(x => `M${x} 0C${x} 60 ${child} 40 ${child} 100`)
}
const below = computed(() => root.value === '' ? ([['offspring', props.chart.offspring], ['siblings', props.chart.siblings], ['mates', props.chart.mates]] as const).filter(([, list]) => list.length) : [])

/** Someone in the rows is chosen by their place, everyone else by their id. */
const place = computed(() => chosen.value !== null && /^[sd]{0,3}$/.test(chosen.value) ? chosen.value : null)
const picked = computed(() => place.value !== null
  ? nodeAt(place.value)
  : [...props.chart.offspring, ...props.chart.siblings, ...props.chart.mates].find(one => one.id === chosen.value) ?? null)

function climb(path: string) {
  root.value = path
  chosen.value = path
}
</script>

<template>
  <div class="@container relative overflow-hidden rounded-panel bg-brand p-3 text-white md:p-7">
    <svg
      class="pointer-events-none absolute inset-0 size-full"
      viewBox="0 0 800 600"
      preserveAspectRatio="none"
      aria-hidden="true"
    >
      <path
        d="M0 380C150 300 260 460 440 400S690 260 800 330V600H0Z"
        fill="#fff"
        fill-opacity=".05"
      />
      <path
        d="M0 470C170 420 300 540 500 480S720 400 800 440V600H0Z"
        fill="#fff"
        fill-opacity=".06"
      />
    </svg>
    <UiButton
      v-if="root"
      tone="light"
      size="sm"
      icon="undo-2"
      class="relative mb-3"
      @click="climb('')"
    >
      {{ $t('family.back_to', { name: pet.name }) }}
    </UiButton>
    <div class="relative flex flex-col">
      <template
        v-for="(row, index) in rows"
        :key="row.up"
      >
        <ol
          class="grid"
          :class="{ '@max-2xl:hidden': row.up === ROWS }"
          :style="{ gridTemplateColumns: `repeat(${row.places.length}, minmax(0, 1fr))` }"
        >
          <li
            v-for="path in row.places"
            :key="path"
            class="flex justify-center px-0.5"
          >
            <FamilyFace
              class="max-w-36"
              :node="nodeAt(path)"
              :role="pending?.includes(path) ? $t('family.waiting') : roleOf(path)"
              :icon="pet.icon"
              :small="row.up > 1"
              :tight="row.up === ROWS"
              :active="chosen === path"
              :waiting="pending?.includes(path)"
              :open="canFill(path)"
              @choose="chosen = path"
            />
          </li>
        </ol>
        <svg
          v-if="index < rows.length - 1"
          class="h-9 w-full @2xl:h-14 rtl:-scale-x-100"
          :class="{ '@max-2xl:hidden': row.up === ROWS }"
          viewBox="0 0 100 100"
          preserveAspectRatio="none"
          aria-hidden="true"
        >
          <template
            v-for="(child, spot) in rows[index + 1]!.places"
            :key="child"
          >
            <path
              v-for="(line, side) in lineTo(spot, rows[index + 1]!.places.length)"
              :key="side"
              :d="line"
              fill="none"
              vector-effect="non-scaling-stroke"
              stroke-linecap="round"
              :stroke="nodeAt(child + 'sd'[side]) ? 'var(--color-mint)' : 'rgb(255 255 255 / .3)'"
              :stroke-width="nodeAt(child + 'sd'[side]) ? 3.5 : 2"
              :stroke-dasharray="nodeAt(child + 'sd'[side]) ? undefined : '3 7'"
            />
          </template>
        </svg>
      </template>
    </div>
    <div
      v-if="below.length"
      class="relative mt-5 grid gap-3 border-t border-white/15 pt-4 md:grid-cols-[repeat(auto-fit,minmax(260px,1fr))]"
    >
      <section
        v-for="[key, list] in below"
        :key="key"
        class="rounded-tile bg-white/8 p-3"
      >
        <h3 class="mb-2 flex items-center gap-2 text-base">
          <UiIcon
            :name="{ offspring: 'baby', siblings: 'users', mates: 'heart' }[key]"
            :size="24"
            class="text-mint"
          />{{ $t(`family.${key}`) }}
        </h3>
        <div class="no-bar flex gap-1 overflow-x-auto py-2">
          <FamilyFace
            v-for="node in list"
            :key="node.id"
            class="w-21! shrink-0"
            small
            :node="node"
            :icon="pet.icon"
            :active="chosen === node.id"
            @choose="chosen = node.id"
          />
        </div>
      </section>
    </div>
    <FamilyPicked
      v-if="chosen !== null"
      class="relative mt-4"
      :node="picked"
      :role="place !== null ? roleOf(place) : undefined"
      :icon="pet.icon"
      :climbable="!!place && place !== root && place.length < 3 && known(place)"
      @climb="climb(place ?? '')"
    >
      <slot
        name="picked"
        :place="place"
        :node="picked"
      />
    </FamilyPicked>
  </div>
</template>
