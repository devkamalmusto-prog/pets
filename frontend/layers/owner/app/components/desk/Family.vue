<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

const props = defineProps<{ pet: Pet }>()
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const { data: tree, loading, error, refresh } = useQuery(() => ownerApi.pedigree(props.pet.id), { client: true })

type Parent = 'sire' | 'dam'
const linking = ref<Parent | null>(null)
const birth = ref(false)

/** Keys read upwards: "s" the father, "sd" his mother. A generation appears only when someone in it is known. */
const generations = computed(() => [['s', 'd'], ['ss', 'sd', 'ds', 'dd'], ['sss', 'ssd', 'sds', 'sdd', 'dss', 'dsd', 'dds', 'ddd']]
  .filter((row, index) => index === 0 || row.some(key => tree.value?.ancestors[key])))
const roleOf = (key: string) => t(`family.role.${key.length > 2 ? (key.endsWith('s') ? 'great_s' : 'great_d') : key}`)
const parentOf = (key: string): Parent | null => key === 's' ? 'sire' : key === 'd' ? 'dam' : null

const unlink = (role: Parent) => act({
  method: 'delete',
  to: ownerApi.parent(props.pet.id, role),
  ask: { title: t('family.unlink_ask', { role: t(`family.role.${role[0]}`) }), yes: t('family.unlink_yes'), icon: 'unlink', tone: 'red' },
}).then(done => done && refresh())
const relatives = computed(() => ([['offspring', tree.value?.offspring], ['siblings', tree.value?.siblings]] as const).filter(([, pets]) => pets?.length))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <template v-if="tree">
      <div class="flex flex-col gap-3">
        <ol
          v-for="row in [...generations].reverse()"
          :key="row.length"
          class="grid gap-2 md:gap-3"
          :class="row.length === 8 ? 'grid-cols-4 lg:grid-cols-8' : row.length === 4 ? 'grid-cols-2 md:grid-cols-4' : 'grid-cols-2'"
        >
          <li
            v-for="key in row"
            :key="key"
            class="flex min-w-0 items-center gap-3 rounded-tile p-3"
            :class="tree.ancestors[key] ? 'bg-page' : 'border-2 border-dashed border-line'"
          >
            <UiAvatar
              :media="tree.ancestors[key]?.photo"
              :icon="tree.ancestors[key]?.species.icon ?? pet.species.icon"
              :size="row.length === 8 ? 40 : 56"
            />
            <div class="min-w-0 flex-1">
              <span class="block text-sm text-mute">{{ roleOf(key) }}</span>
              <b class="block truncate">
                <UiLink
                  v-if="tree.ancestors[key]"
                  :to="`/pets/${tree.ancestors[key].slug}`"
                  class="hover:underline"
                >{{ tree.ancestors[key].name }}</UiLink>
                <template v-else>{{ $t(parentOf(key) && tree.pending.includes(parentOf(key)!) ? 'family.waiting' : 'family.unknown') }}</template>
              </b>
            </div>
            <template v-if="parentOf(key)">
              <UiButton
                v-if="tree.ancestors[key]"
                tone="ghost"
                size="sm"
                icon="unlink"
                :label="$t('family.unlink')"
                @click="unlink(parentOf(key)!)"
              />
              <UiButton
                v-else-if="!tree.pending.includes(parentOf(key)!)"
                size="sm"
                icon="link"
                @click="linking = parentOf(key)"
              >
                {{ $t('family.link') }}
              </UiButton>
            </template>
          </li>
        </ol>
        <div class="flex items-center gap-3 self-center rounded-tile bg-brand py-2.5 pe-6 ps-2.5 text-white">
          <UiAvatar
            :media="pet.photo"
            :icon="pet.species.icon"
            :size="56"
          />
          <b class="text-xl">{{ pet.name }}</b>
        </div>
      </div>
      <section
        v-for="[key, pets] in relatives"
        :key="key"
        class="flex flex-col gap-2.5"
      >
        <h3 class="text-lg">
          {{ $t(`family.${key}`) }}
        </h3>
        <div class="flex flex-wrap gap-2">
          <UiLink
            v-for="relative in pets"
            :key="relative.id"
            :to="`/pets/${relative.slug}`"
            class="flex items-center gap-2.5 rounded-2xl bg-page p-2 pe-4 font-bold hover:bg-well"
          >
            <UiAvatar
              :media="relative.photo"
              :icon="relative.species.icon"
              :size="44"
            />{{ relative.name }}
          </UiLink>
        </div>
      </section>
      <section
        v-if="pet.gender !== 'male'"
        class="flex flex-wrap items-center gap-3 rounded-tile bg-page p-4"
      >
        <UiIcon
          name="baby"
          :size="38"
          class="text-brand"
        />
        <div class="min-w-40 flex-1">
          <b class="block">{{ $t('family.litters') }}</b>
          <p class="text-sm text-mute">
            {{ tree.litters.length ? tree.litters.map(litter => `${date(litter.born_on, 'medium')} (${litter.count})${litter.confirmed ? '' : ` ${$t('family.waiting')}`}`).join('، ') : $t('family.litters_body') }}
          </p>
        </div>
        <UiButton
          icon="plus"
          @click="birth = true"
        >
          {{ $t('family.birth') }}
        </UiButton>
      </section>
    </template>
  </UiAsync>
  <DeskParentForm
    v-if="linking"
    :model-value="true"
    :pet="pet"
    :role="linking"
    @update:model-value="linking = null"
    @saved="refresh"
  />
  <DeskLitterForm
    v-if="birth"
    v-model="birth"
    :pet="pet"
    @saved="refresh"
  />
</template>
