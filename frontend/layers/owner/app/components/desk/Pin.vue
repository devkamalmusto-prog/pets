<script setup lang="ts">
import type { Pet, VisitPin } from '#layers/core/shared/types/pets'

/** Six digits for the vet. They open the file for this visit only. */
const props = defineProps<{ pet: Pet }>()
const open = defineModel<boolean>({ required: true })
const { t } = useI18n()
const { time } = useFormat()
const act = useAct()
const pin = shallowRef<VisitPin | null>(null)

async function issue() {
  const answer = await act({ method: 'post', to: ownerApi.pin(props.pet.id), ask: { title: t('owner.pin.ask'), body: t('owner.pin.ask_body', { name: props.pet.name }), yes: t('owner.pin.yes'), icon: 'key-round' } })
  if (answer) pin.value = answer.data
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('owner.pin.title')"
  >
    <div class="flex flex-col items-center gap-4 text-center">
      <UiWell
        icon="stethoscope"
        :size="96"
        tone="mint"
      />
      <template v-if="pin">
        <div class="grid w-full grid-cols-2 gap-2">
          <p
            v-for="part in [{ label: $t('pet.code'), value: pet.qr.code }, { label: $t('owner.pin.pin'), value: pin.pin }]"
            :key="part.label"
            class="rounded-tile bg-page p-3"
          >
            <span class="block text-sm text-mute">{{ part.label }}</span>
            <bdi
              dir="ltr"
              class="text-2xl font-extrabold tracking-widest tabular-nums"
            >{{ part.value }}</bdi>
          </p>
        </div>
        <p class="text-mute">
          {{ $t('owner.pin.until', { time: time(pin.expires_at) }) }}
        </p>
      </template>
      <p
        v-else
        class="text-lg text-mute"
      >
        {{ $t('owner.pin.body') }}
      </p>
      <UiButton
        icon="key-round"
        :tone="pin ? 'soft' : 'brand'"
        @click="issue"
      >
        {{ $t(pin ? 'owner.pin.again' : 'owner.pin.make') }}
      </UiButton>
    </div>
  </UiDialog>
</template>
