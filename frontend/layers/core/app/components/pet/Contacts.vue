<script setup lang="ts">
import type { PetCard } from '#layers/core/shared/types/pets'

/** Who to reach about a lost pet, as large as a hurry needs: names, numbers, WhatsApp and a message. */
const props = defineProps<{ card: PetCard }>()
const { t } = useI18n()
const ICONS = { owner: 'user', organization: 'building-2', emergency: 'phone-call' } as const
const people = computed(() => props.card.contacts.map(one => ({ ...one, name: one.name ?? t(`contact.${one.role}`), icon: ICONS[one.role] })))
const words = computed(() => encodeURIComponent(t('contact.words', { name: props.card.name, code: props.card.code })))
const whatsapp = (phone: string) => `https://wa.me/${phone.replace(/\D/g, '')}?text=${words.value}`
</script>

<template>
  <section
    class="flex flex-col gap-3 rounded-panel bg-red-well p-4 shadow-[inset_0_0_0_2px_var(--color-red)] md:p-5"
    :aria-label="$t('contact.title')"
  >
    <h2 class="flex items-center gap-2.5 text-xl text-red">
      <UiIcon
        name="siren"
        :size="34"
      />{{ $t('contact.title') }}
    </h2>
    <article
      v-for="one in people"
      :key="one.role + one.phone"
      class="flex flex-wrap items-center gap-3 rounded-tile bg-card p-3.5"
    >
      <UiAvatar
        v-if="one.role !== 'emergency' && card.owner"
        :media="card.owner.avatar"
        :name="one.name"
        :icon="one.icon"
        :size="64"
        ring="mint"
      />
      <UiWell
        v-else
        :icon="one.icon"
        :size="64"
        tone="red"
      />
      <div class="min-w-0 flex-1 basis-40">
        <small class="text-mute">{{ $t(`contact.${one.role}`) }}</small>
        <b class="block truncate text-lg leading-snug">{{ one.name }}</b>
        <a
          :href="`tel:${one.phone}`"
          dir="ltr"
          class="block w-fit text-xl font-extrabold tabular-nums text-red hover:underline"
        >{{ one.phone }}</a>
      </div>
      <span class="flex w-full gap-2 *:flex-1 sm:w-auto">
        <UiButton
          :to="`tel:${one.phone}`"
          tone="red"
          size="lg"
          icon="phone"
        >
          {{ $t('common.call') }}
        </UiButton>
        <UiButton
          :to="whatsapp(one.phone)"
          tone="mint"
          size="lg"
          icon="message-circle"
        >
          {{ $t('profile.whatsapp') }}
        </UiButton>
      </span>
    </article>
    <p
      v-if="!people.length"
      class="text-lg"
    >
      {{ $t('contact.hidden') }}
    </p>
    <div class="grid gap-2 sm:grid-cols-2">
      <UiButton
        v-if="card.alert"
        :to="`/lost/${card.alert.id}/seen`"
        size="lg"
        icon="map-pin"
      >
        {{ $t('contact.seen') }}
      </UiButton>
      <SocialMessageButton
        v-if="card.owner"
        size="lg"
        tone="line"
        :person-id="card.owner.type === 'person' ? card.owner.id : undefined"
        :organization-id="card.owner.type === 'organization' ? card.owner.id : undefined"
        :name="card.owner.name"
      />
    </div>
    <p
      v-if="card.alert?.reward"
      class="flex items-center gap-2 font-bold text-red"
    >
      <UiIcon
        name="gift"
        :size="26"
      />{{ card.alert.reward }}
    </p>
  </section>
</template>
