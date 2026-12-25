<script setup lang="ts">
import type { Pet, VisitPin } from '#layers/core/shared/types/pets'

/** Six digits for the vet. They open the file for this visit only. */
const props = defineProps<{ pet: Pet }>()
const { t } = useI18n()
const { time } = useFormat()
const act = useAct()
const pin = shallowRef<VisitPin | null>(null)
const steps = ['one', 'two', 'three'] as const

async function issue() {
  const answer = await act({ method: 'post', to: ownerApi.pin(props.pet.id), ask: { title: t('owner.pin.ask'), body: t('owner.pin.ask_body', { name: props.pet.name }), yes: t('owner.pin.yes'), icon: 'key-round' } })
  if (answer) pin.value = answer.data
}
</script>

<template>
  <div class="grid items-center gap-6 md:grid-cols-2">
    <div class="mx-auto size-60 rounded-panel bg-page p-5 text-brand">
      <UiQr
        :value="pet.qr.url"
        class="size-full"
      />
    </div>
    <div class="flex flex-col gap-4">
      <div class="grid grid-cols-2 gap-2">
        <p
          v-for="part in [{ label: $t('pet.code'), value: pet.qr.code }, { label: $t('owner.pin.pin'), value: pin?.pin ?? '••••••' }]"
          :key="part.label"
          class="rounded-tile bg-page p-3 text-center"
        >
          <span class="block text-sm text-mute">{{ part.label }}</span>
          <bdi
            dir="ltr"
            class="text-2xl font-extrabold tracking-widest tabular-nums"
          >{{ part.value }}</bdi>
        </p>
      </div>
      <p
        v-if="pin"
        class="text-center text-mute"
      >
        {{ $t('owner.pin.until', { time: time(pin.expires_at) }) }}
      </p>
      <ol
        v-else
        class="flex flex-col gap-2.5"
      >
        <li
          v-for="(step, index) in steps"
          :key="step"
          class="flex items-center gap-3"
        >
          <b class="grid size-9 shrink-0 place-items-center rounded-full bg-well text-brand">{{ index + 1 }}</b>{{ $t(`owner.pin.${step}`) }}
        </li>
      </ol>
      <UiButton
        icon="key-round"
        size="lg"
        :tone="pin ? 'soft' : 'brand'"
        @click="issue"
      >
        {{ $t(pin ? 'owner.pin.again' : 'owner.pin.make') }}
      </UiButton>
    </div>
  </div>
</template>
