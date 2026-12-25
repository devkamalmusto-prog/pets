<script setup lang="ts">
/** The parts of the platform, each one tap away. */
const { t } = useI18n()
const doors = computed(() => [
  { to: '/vets', icon: 'stethoscope', key: 'vets' },
  { to: '/directory?kind=clinic', icon: 'hospital', key: 'clinics' },
  { to: '/directory?kind=shelter', icon: 'house-heart', key: 'shelters' },
  { to: '/directory?kind=store', icon: 'store', key: 'stores' },
  { to: '/adopt', icon: 'cat', key: 'adopt' },
  { to: '/community', icon: 'users', key: 'community' },
].map(door => ({ ...door, title: t(`home.doors.${door.key}`) })))
</script>

<template>
  <nav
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
