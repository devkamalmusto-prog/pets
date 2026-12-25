<script setup lang="ts">
import type { FamilyNode } from '#layers/core/shared/types/family'
import type { Pet } from '#layers/core/shared/types/pets'

/** The tree the owner builds: cards linked by their code, and relatives they write themselves. */
const props = defineProps<{ pet: Pet }>()
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()
const { data: tree, loading, error, refresh } = useQuery(() => ownerApi.pedigree(props.pet.id), { client: true })
const chosen = ref<string | null>(null)
const base = `/app/pets/${props.pet.id}/family`

const PLACES = { sire: 's', dam: 'd' } as const
const pending = computed(() => tree.value?.pending.map(role => PLACES[role]) ?? [])
const roleAt = (place: string) => place === 's' ? 'sire' : 'dam'

const unlink = (place: string) => act({
  method: 'delete',
  to: ownerApi.parent(props.pet.id, roleAt(place)),
  ask: { title: t('family.unlink_ask', { role: t(`family.role.${place}`) }), yes: t('family.unlink_yes'), icon: 'unlink', tone: 'red' },
}).then(done => done && refresh())
const erase = (node: FamilyNode) => act({
  method: 'delete',
  to: ownerApi.relative(props.pet.id, node.id),
  ask: { title: t('family.erase_ask', { name: node.name }), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' },
}).then((done) => {
  if (!done) return
  chosen.value = null
  void refresh()
})
/** A child with a card of its own leaves the family from either side. */
const isChild = (node: FamilyNode) => !node.written && !!tree.value?.offspring.some(one => one.id === node.id)
const disown = (node: FamilyNode) => act({
  method: 'delete',
  to: ownerApi.child(props.pet.id, node.id),
  ask: { title: t('family.disown_ask', { name: node.name }), body: t('family.disown_body'), yes: t('family.unlink_yes'), icon: 'unlink', tone: 'red' },
}).then(done => done && refresh())
const more = [['relatives/new?kind=sibling', 'users', 'sibling'], ['relatives/new?kind=mate', 'user-plus', 'mate'], ['child', 'baby', 'child'], ['mating', 'heart', 'mating']] as const
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    tall
    @retry="refresh"
  >
    <template v-if="tree">
      <p class="text-mute">
        {{ $t('family.hint') }}
      </p>
      <FamilyTree
        v-model:chosen="chosen"
        editable
        :chart="tree"
        :pending="pending"
        :pet="{ ...pet, icon: pet.species.icon }"
      >
        <template #picked="{ place, node }">
          <template v-if="!node && place">
            <UiButton
              v-if="place.length === 1"
              size="sm"
              icon="link"
              :to="`${base}/parent?role=${roleAt(place)}`"
            >
              {{ $t('family.link') }}
            </UiButton>
            <UiButton
              size="sm"
              :tone="place.length === 1 ? 'soft' : 'brand'"
              icon="pencil"
              :to="`${base}/relatives/new?place=${place}`"
            >
              {{ $t('family.write') }}
            </UiButton>
          </template>
          <template v-else-if="node?.written && node.mine">
            <UiButton
              size="sm"
              tone="soft"
              icon="pencil"
              :to="`${base}/relatives/${node.id}`"
            >
              {{ $t('common.edit') }}
            </UiButton>
            <UiButton
              size="sm"
              tone="ghost"
              icon="trash-2"
              class="text-red"
              :label="$t('common.delete')"
              @click="erase(node)"
            />
          </template>
          <UiButton
            v-else-if="node && place?.length === 1"
            size="sm"
            tone="line"
            icon="unlink"
            @click="unlink(place)"
          >
            {{ $t('family.unlink') }}
          </UiButton>
          <UiButton
            v-else-if="node && isChild(node)"
            size="sm"
            tone="line"
            icon="unlink"
            @click="disown(node)"
          >
            {{ $t('family.unlink') }}
          </UiButton>
        </template>
      </FamilyTree>
      <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
        <UiButton
          v-for="[path, icon, name] in more"
          :key="name"
          tone="soft"
          size="lg"
          :icon="icon"
          :to="`${base}/${path}`"
        >
          {{ $t(`family.add.${name}`) }}
        </UiButton>
        <UiButton
          v-if="pet.gender !== 'male'"
          size="lg"
          icon="plus"
          :to="`${base}/litter`"
        >
          {{ $t('family.birth') }}
        </UiButton>
      </div>
      <section v-if="tree.matings.length">
        <h3 class="text-xl">
          {{ $t('family.matings') }}
        </h3>
        <UiRows>
          <FamilyMating
            v-for="row in tree.matings"
            :key="row.id"
            :mating="row"
            :pet-id="pet.id"
            @changed="refresh"
          />
        </UiRows>
      </section>
      <section v-if="tree.litters.length">
        <h3 class="text-xl">
          {{ $t('family.litters') }}
        </h3>
        <UiRows>
          <UiRow
            v-for="litter in tree.litters"
            :key="litter.id"
            icon="baby"
            tone="mint"
            :title="litter.names.join($t('common.comma'))"
            :sub="litter.mate ? $t('family.with', { name: litter.mate }) : undefined"
            :when="date(litter.born_on)"
          >
            <template #state>
              <UiTag
                :tone="litter.confirmed ? 'mint' : 'amber'"
                :icon="litter.confirmed ? 'circle-check' : 'clock'"
              >
                {{ litter.confirmed ? $t('family.born', { n: litter.count }, litter.count) : $t('family.waiting') }}
              </UiTag>
            </template>
          </UiRow>
        </UiRows>
      </section>
    </template>
  </UiAsync>
</template>
