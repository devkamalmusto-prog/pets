<script setup lang="ts">
/** Phone navigation, like a native app: links around one raised button. */
const { bar, main, isOpen } = useNav()
const half = computed(() => main.value ? Math.ceil(bar.value.length / 2) : bar.value.length)
</script>

<template>
  <nav
    :aria-label="$t('nav.main')"
    class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-line bg-card pb-[env(safe-area-inset-bottom)] md:hidden"
  >
    <div class="grid h-19 auto-cols-fr grid-flow-col items-center px-1.5">
      <template
        v-for="(item, index) in bar"
        :key="item.to"
      >
        <UiLink
          v-if="main && index === half"
          :to="main.to"
          class="flex flex-col items-center gap-1 text-[0.84375rem] font-bold text-brand"
        >
          <span class="-mt-7 grid size-15.5 place-items-center rounded-tile bg-brand text-white ring-5 ring-card"><UiIcon
            :name="main.icon"
            :size="34"
          /></span>
          {{ main.label }}
        </UiLink>
        <UiLink
          :to="item.to"
          :aria-current="isOpen(item) ? 'page' : undefined"
          class="flex h-16 flex-col items-center justify-center gap-1 rounded-2xl text-[0.84375rem] font-bold text-mute aria-[current=page]:text-brand aria-[current=page]:[&_svg]:fill-well"
        >
          <UiIcon
            :name="item.icon"
            :size="29"
          />
          {{ item.label }}
        </UiLink>
      </template>
    </div>
  </nav>
</template>
