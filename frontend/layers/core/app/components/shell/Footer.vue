<script setup lang="ts">
const { data: site } = useQuery(() => openApi.site)
const { t } = useI18n()
const links = computed(() => [
  { to: '/directory', label: t('nav.directory') },
  { to: '/vets', label: t('nav.vets') },
  { to: '/adopt', label: t('nav.adopt') },
  { to: '/lost', label: t('nav.lost') },
  { to: '/community', label: t('nav.community') },
  { to: '/occasions', label: t('nav.occasions') },
  { to: '/pricing', label: t('nav.pricing') },
  ...(site.value?.pages ?? []).map(page => ({ to: `/pages/${page.slug}`, label: page.title })),
])
</script>

<template>
  <footer class="no-print mt-6 bg-brand text-white">
    <div class="wrap flex flex-col items-center gap-4 py-7 md:flex-row md:justify-between">
      <img
        src="/brand/mark-white.webp"
        alt="Pety"
        width="320"
        height="302"
        loading="lazy"
        class="h-13 w-auto"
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
  </footer>
</template>
