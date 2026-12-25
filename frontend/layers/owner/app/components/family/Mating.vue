<script setup lang="ts">
import type { Mating } from '#layers/core/shared/types/family'

/** One mating in the tree of either side, with whatever its reader may do now. */
const props = defineProps<{ mating: Mating, /** The side whose page shows it. */ petId?: string }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { date, join } = useFormat()
const { me } = useSession()
const act = useAct()
const mate = computed(() => props.mating.male.id === props.petId ? props.mating.female : props.mating.male)
const title = computed(() => props.petId ? mate.value.name : t('family.couple', { male: props.mating.male.name, female: props.mating.female.name }))
const keeper = computed(() => props.mating.male_owner.id === me.value?.id ? props.mating.female_owner : props.mating.male_owner)
const sub = computed(() => join([
  keeper.value.id === me.value?.id ? null : keeper.value.name,
  props.mating.expected_on && !props.mating.litters ? t('family.expected', { date: date(props.mating.expected_on, 'medium') }) : null,
  props.mating.note,
]))
const births = computed(() => props.mating.status === 'accepted' && !props.mating.planned && props.mating.female_owner.id === me.value?.id)

const answer = (approve: boolean) => act({
  method: 'post',
  to: ownerApi.answerMating(props.mating.id),
  body: { approve },
  ask: { title: t(approve ? 'family.mating_yes' : 'family.mating_no'), body: t(approve ? 'family.mating_yes_body' : 'family.mating_no_body'), yes: t(approve ? 'requests.accept_yes' : 'requests.decline_yes'), icon: 'heart', tone: approve ? 'mint' : 'red' },
}).then(done => done && emit('changed'))
const remove = () => act({ method: 'delete', to: ownerApi.mating(props.mating.id), ask: { title: t('family.mating_delete'), body: t('family.mating_delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } }).then(done => done && emit('changed'))
</script>

<template>
  <UiRow
    :title="title"
    :sub="sub"
    :when="mating.met_on ? date(mating.met_on, 'medium') : $t('family.no_date')"
    :to="petId ? `/pets/${mate.slug}` : undefined"
  >
    <template #lead>
      <UiAvatar
        :media="mate.photo"
        :icon="mate.species.icon"
        :size="56"
      />
    </template>
    <template #state>
      <UiTag
        v-if="mating.status !== 'accepted'"
        :tone="REQUEST_STATUS[mating.status].tone"
        :icon="REQUEST_STATUS[mating.status].icon"
      >
        {{ $t(`requests.status.${mating.status}`) }}
      </UiTag>
      <UiTag
        v-else
        tone="mint"
        :icon="mating.planned ? 'calendar-clock' : 'heart'"
      >
        {{ $t(mating.planned ? 'family.planned' : 'family.married') }}
      </UiTag>
      <UiTag
        v-if="mating.litters"
        icon="baby"
      >
        {{ $t('family.litters_n', { n: mating.litters }, mating.litters) }}
      </UiTag>
    </template>
    <template v-if="mating.incoming">
      <UiButton
        tone="mint"
        size="sm"
        icon="check"
        @click="answer(true)"
      >
        {{ $t('requests.accept') }}
      </UiButton>
      <UiButton
        tone="line"
        size="sm"
        icon="x"
        :label="$t('requests.decline')"
        @click="answer(false)"
      />
    </template>
    <template v-else>
      <UiButton
        v-if="births"
        tone="mint"
        size="sm"
        icon="baby"
        :to="`/app/pets/${mating.female.id}/family/litter?mating=${mating.id}`"
      >
        {{ $t('family.birth') }}
      </UiButton>
      <SocialMessageButton
        v-if="keeper.id !== me?.id"
        size="sm"
        bare
        :person-id="keeper.id"
        :name="keeper.name"
      />
      <UiButton
        v-if="mating.person.id === me?.id && ['pending', 'accepted'].includes(mating.status)"
        tone="ghost"
        size="sm"
        icon="pencil"
        :label="$t('common.edit')"
        :to="`/app/pets/${mating.male_owner.id === me?.id ? mating.male.id : mating.female.id}/family/mating?id=${mating.id}`"
      />
      <UiButton
        v-if="!mating.litters"
        tone="ghost"
        size="sm"
        icon="trash-2"
        class="text-red"
        :label="$t('common.delete')"
        @click="remove"
      />
    </template>
  </UiRow>
</template>
