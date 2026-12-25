<script setup lang="ts">
/** Everything a person may open, as large tiles. Tiles they have no right to never appear. */
const open = defineModel<boolean>({ required: true })
const { me, can, leave } = useSession()
const { t } = useI18n()
const confirm = useConfirm()

const tiles = computed(() => [
  can('pets.manage') && { to: '/app', icon: 'paw-print', label: t('nav.my_pets') },
  can('medical.sign') && { to: '/vet', icon: 'stethoscope', label: t('nav.vet_area') },
  { to: '/app/work', icon: 'building-2', label: t('nav.work') },
  can('admin.view') && { to: '/admin', icon: 'layout-dashboard', label: t('nav.admin_area') },
  { to: '/app/profile', icon: 'settings', label: t('nav.account') },
  { to: '/', icon: 'globe', label: t('nav.back_to_site') },
].filter(tile => tile !== false))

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
    <div class="grid grid-cols-2 gap-2.5">
      <UiLink
        v-for="tile in tiles"
        :key="tile.to"
        :to="tile.to"
        class="flex min-h-28 flex-col items-center justify-center gap-2 rounded-tile text-center font-bold line-inset hover:shadow-[inset_0_0_0_2px_var(--color-brand)]"
      >
        <UiWell
          :icon="tile.icon"
          :size="56"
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
