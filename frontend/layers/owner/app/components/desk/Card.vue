<script setup lang="ts">
import type { CardPrivacy, Pet, PetStatus } from '#layers/core/shared/types/pets'

/** What others see, the pet's state, and the steps that change who it belongs to. */
const props = defineProps<{ pet: Pet }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const localePath = useLocalePath()
const act = useAct()
const share = useShare()
const transferring = ref(false)

const STATES = ['active', 'for_adoption', 'traveling', 'memorial'] as const
const states = computed(() => STATES.map(value => ({ value, label: t(`pet.status.${value}`), icon: PET_STATUS[value].icon })))
const setStatus = (status: string | null) => status && status !== props.pet.status && act({
  method: 'patch',
  to: ownerApi.status(props.pet.id),
  body: { status },
  ask: { title: t('owner.card.status_ask', { status: t(`pet.status.${status as PetStatus}`) }), body: t(`owner.card.status_body.${status}`), yes: t('common.yes_save'), icon: PET_STATUS[status as PetStatus].icon },
}).then(done => done && emit('changed'))

const SHOWN: [keyof CardPrivacy, string][] = [['show_owner', 'user'], ['show_area', 'map-pin'], ['show_health', 'syringe'], ['show_phone', 'phone'], ['lost_show_phone', 'siren'], ['lost_show_health', 'shield-alert']]
const setPrivacy = (key: keyof CardPrivacy, on: boolean) => act({
  method: 'patch',
  to: ownerApi.privacy(props.pet.id),
  body: { [key]: on },
  ask: { title: t(on ? 'owner.card.show_ask' : 'owner.card.hide_ask', { what: t(`owner.privacy.${key}`) }), yes: t('common.yes_save'), icon: on ? 'eye' : 'eye-off' },
}).then(done => done && emit('changed'))

async function remove() {
  const done = await act({ method: 'delete', to: ownerApi.pet(props.pet.id), ask: { title: t('owner.delete_ask', { name: props.pet.name }), body: t('owner.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } })
  if (done) await navigateTo(localePath('/app/pets'))
}
</script>

<template>
  <div class="grid items-start gap-5 md:grid-cols-2">
    <div class="flex flex-col gap-4">
      <UiText
        :model-value="pet.qr.url.replace(/^https?:\/\//, '')"
        icon="lock"
        ltr
        disabled
        :label="$t('owner.card.link')"
        :hint="$t('owner.card.link_hint')"
      />
      <div class="flex flex-wrap gap-2">
        <UiButton
          :to="`/pets/${pet.slug}`"
          icon="id-card"
        >
          {{ $t('pet.open_card') }}
        </UiButton>
        <UiButton
          tone="soft"
          icon="share-2"
          @click="share(pet.name, pet.qr.url)"
        >
          {{ $t('common.share') }}
        </UiButton>
        <UiButton
          :to="`/app/pets/${pet.id}/print`"
          tone="soft"
          icon="printer"
        >
          {{ $t('common.print') }}
        </UiButton>
      </div>
      <UiChoice
        v-if="STATES.some(state => state === pet.status)"
        :model-value="pet.status"
        :columns="4"
        :label="$t('owner.card.status')"
        :choices="states"
        @update:model-value="setStatus"
      />
      <div class="flex flex-wrap gap-2 border-t border-line pt-4">
        <UiButton
          :to="`/app/pets/${pet.id}/edit`"
          tone="line"
          icon="pencil"
        >
          {{ $t('common.edit') }}
        </UiButton>
        <UiButton
          tone="line"
          icon="arrow-left-right"
          @click="transferring = true"
        >
          {{ $t('owner.transfer.title') }}
        </UiButton>
        <UiButton
          tone="line"
          icon="trash-2"
          class="text-red"
          @click="remove"
        >
          {{ $t('common.delete') }}
        </UiButton>
      </div>
    </div>
    <div class="flex flex-col gap-2">
      <b>{{ $t('owner.card.privacy') }}</b>
      <UiToggle
        v-for="[key, icon] in SHOWN"
        :key="key"
        :model-value="pet.qr.privacy[key]"
        :icon="icon"
        :label="$t(`owner.privacy.${key}`)"
        @update:model-value="setPrivacy(key, $event)"
      />
    </div>
  </div>
  <DeskTransferForm
    v-if="transferring"
    v-model="transferring"
    :pet="pet"
  />
</template>
