import type { BrandPicture, Look, Settings, Setup } from '#layers/core/shared/types/setup'
import { DESIGNED, lookStyle } from '#layers/core/shared/utils/setup'

const fresh = endpoint<Setup>('public/setup')
const DRAWN: Record<BrandPicture, string> = {
  mark: '/brand/mark.webp',
  mark_white: '/brand/mark-white.webp',
  word: '/brand/word.webp',
  dog: '/brand/dog.webp',
  cat: '/brand/cat.webp',
  share: '/icon-512.png',
}

/** What the team chose in the admin area: name, pictures, menus, sections, map and the rest. */
export function useSetup() {
  const { $setup, $applySetup, $paint } = useNuxtApp()
  const api = useApi()
  const { public: { siteUrl } } = useRuntimeConfig()

  const of = <K extends keyof Settings>(group: K) => computed(() => ({ ...DESIGNED[group], ...$setup.value.settings[group] }) as Settings[K])
  const brand = of('brand')
  const picture = (name: BrandPicture) => brand.value[name]?.url ?? DRAWN[name]

  return {
    setup: $setup,
    of,
    brand: computed(() => brand.value.name),
    picture,
    /** With its host, for search engines and shared links. */
    address: (name: BrandPicture) => new URL(picture(name), siteUrl).href,
    downloads: computed(() => $setup.value.downloads),
    /** Paints this tab with colours that are not saved yet. Without any, the saved ones come back. */
    preview: (look?: Look) => $paint(lookStyle(look ?? $setup.value.settings.look)),
    reload: async () => $applySetup((await api.get(fresh)).data),
  }
}
