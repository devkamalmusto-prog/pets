<script setup lang="ts">
/** The parts of the platform, each one tap away. */
const { t } = useI18n()
const chosen = useSetup().of('home')
const doors = computed(() => chosenPlaces(DOOR_LINKS, chosen.value.doors).map(door => ({ ...door, title: t(`home.doors.${door.key}`) })))
</script>

<template>
  <nav
    v-if="doors.length"
    :aria-label="$t('home.doors.title')"
    class="grid grid-cols-3 gap-2.5 md:grid-cols-6 md:gap-4"
  >
    <UiLink
      v-for="door in doors"
      :key="door.key"
      :to="door.to"
      class="flex min-h-32 flex-col items-center justify-center gap-2.5 rounded-tile bg-card p-2 text-center font-bold line-inset hover:shadow-[inset_0_0_0_2px_var(--color-brand)] md:min-h-40"
    >
      <UiWell
        :icon="door.icon"
        :size="72"
      />
      {{ door.title }}
    </UiLink>
  </nav>
</template>
