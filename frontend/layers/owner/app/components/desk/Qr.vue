<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'

defineProps<{ pet: Pet }>()
const open = defineModel<boolean>({ required: true })
const share = useShare()
</script>

<template>
  <UiDialog
    v-model="open"
    :title="$t('owner.qr.title', { name: pet.name })"
  >
    <div class="mx-auto size-60 rounded-panel bg-page p-5 text-brand">
      <UiQr
        :value="pet.qr.url"
        class="size-full"
      />
    </div>
    <p class="text-center">
      <span class="text-mute">{{ $t('pet.code') }}</span>
      <bdi
        dir="ltr"
        class="block text-2xl font-extrabold tracking-widest tabular-nums"
      >{{ pet.qr.code }}</bdi>
    </p>
    <div class="grid grid-cols-2 gap-2">
      <UiButton
        :to="`/app/pets/${pet.id}/print`"
        icon="printer"
      >
        {{ $t('owner.qr.print') }}
      </UiButton>
      <UiButton
        tone="soft"
        icon="share-2"
        @click="share(pet.name, pet.qr.url)"
      >
        {{ $t('common.share') }}
      </UiButton>
    </div>
  </UiDialog>
</template>
