<script setup lang="ts">
/** Everything a person may open, as large tiles. Tiles they have no right to never appear. */
const open = defineModel<boolean>({ required: true })
const { me, can, leave } = useSession()
const { t } = useI18n()
const confirm = useConfirm()
const { items, bar, main } = useNav()

const tiles = computed(() => [
  can('pets.manage') && { to: '/app', icon: 'paw-print', label: t('nav.my_pets') },
  can('pets.manage') && { to: '/app/agenda', icon: 'calendar-days', label: t('nav.agenda') },
  can('pets.manage') && { to: '/app/bookings', icon: 'calendar-check', label: t('nav.bookings') },
  can('pets.manage') && { to: '/app/stays', icon: 'bed-single', label: t('nav.stays') },
  can('community.write') && { to: '/chat', icon: 'message-circle', label: t('nav.chat') },
  can('pets.manage') && { to: '/app/occasions', icon: 'party-popper', label: t('nav.occasions') },
  can('pets.manage') && { to: '/app/requests', icon: 'inbox', label: t('nav.requests') },
  can('pets.manage') && { to: '/app/billing', icon: 'badge-percent', label: t('nav.billing') },
  can('pets.manage') && { to: '/app/orders', icon: 'package', label: t('nav.orders') },
  can('medical.sign') && { to: '/vet', icon: 'stethoscope', label: t('nav.vet_area') },
  can('medical.sign') && { to: '/desk', icon: 'calendar-check', label: t('nav.desk') },
  { to: '/app/work', icon: 'building-2', label: t('nav.work') },
  can('admin.view') && { to: '/admin', icon: 'layout-dashboard', label: t('nav.admin_area') },
  { to: '/app/profile', icon: 'settings', label: t('nav.account') },
  { to: '/', icon: 'globe', label: t('nav.back_to_site') },
].filter(tile => tile !== false))

/** Links of this area that found no room in the phone's bottom bar. */
const hidden = computed(() => items.value.filter(({ to }) => ![...bar.value, main.value, ...tiles.value].some(shown => shown?.to === to)))

const route = useRoute()
watch(() => route.fullPath, () => open.value = false)

async function out() {
  open.value = false
  await confirm({ title: t('nav.logout_ask'), yes: t('nav.logout_yes'), icon: 'log-out', tone: 'brand' }, leave)
}
</script>

<template>
  <UiDialog
    v-model="open"
    :title="me?.name ?? ''"
  >
    <div class="grid grid-cols-3 gap-2">
      <UiLink
        v-for="(tile, at) in [...hidden, ...tiles]"
        :key="tile.to"
        :to="tile.to"
        class="flex min-h-26 flex-col items-center justify-center gap-2 rounded-tile text-center font-bold line-inset hover:shadow-[inset_0_0_0_2px_var(--color-brand)]"
        :class="{ 'md:hidden': at < hidden.length }"
      >
        <UiWell
          :icon="tile.icon"
          :size="50"
        />
        {{ tile.label }}
      </UiLink>
    </div>
    <UiButton
      tone="soft"
      icon="log-out"
      @click="out"
    >
      {{ $t('nav.logout') }}
    </UiButton>
  </UiDialog>
</template>
