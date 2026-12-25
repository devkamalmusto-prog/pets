<script setup lang="ts">
const { data: site } = useQuery(() => openApi.site, { same: true })
const { t } = useI18n()
const { brand, picture, of } = useSetup()
const menus = of('menus')
const contact = of('contact')

const links = computed(() => [
  ...chosenPlaces(MENU_LINKS.site, menus.value.footer).map(place => ({ to: place.to, label: t(`nav.${place.key}`) })),
  ...(site.value?.pages ?? []).map(page => ({ to: `/pages/${page.slug}`, label: page.title })),
])

const WAYS = [['phone', 'phone', 'tel:'], ['email', 'mail', 'mailto:'], ['whatsapp', 'message-circle', ''], ['facebook', 'thumbs-up', ''], ['instagram', 'camera', ''], ['telegram', 'send', ''], ['youtube', 'video', '']] as const
/** A number or an address is written out. A page elsewhere shows its name. */
const ways = computed(() => WAYS.flatMap(([key, icon, scheme]) => {
  const value = contact.value[key]
  return value ? [{ key, icon, to: scheme + value, label: scheme ? value : t(`nav.contact.${key}`) }] : []
}))
</script>

<template>
  <footer class="no-print mt-6 bg-brand text-white">
    <div class="wrap flex flex-col items-center gap-4 py-7 md:flex-row md:justify-between">
      <img
        :src="picture('mark_white')"
        :alt="brand"
        width="320"
        height="302"
        loading="lazy"
        class="h-13 w-auto object-contain"
      >
      <nav
        :aria-label="$t('nav.footer')"
        class="flex flex-wrap justify-center gap-x-1"
      >
        <UiLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="rounded-xl px-3 py-2.5 font-bold hover:bg-white/10"
        >
          {{ link.label }}
        </UiLink>
      </nav>
    </div>
    <address
      v-if="ways.length"
      class="wrap flex flex-wrap justify-center gap-x-1 pb-7 not-italic md:justify-start"
    >
      <UiLink
        v-for="way in ways"
        :key="way.key"
        :to="way.to"
        class="flex items-center gap-2 rounded-xl px-3 py-2.5 font-bold hover:bg-white/10"
      >
        <UiIcon :name="way.icon" />
        <bdi>{{ way.label }}</bdi>
      </UiLink>
    </address>
  </footer>
</template>
