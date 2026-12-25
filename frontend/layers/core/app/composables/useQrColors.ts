import type { QrLook } from '#layers/core/shared/types/tags'

/** The colours offered for a code, as the team set them, and the look of a code nobody has designed yet. */
export function useQrColors() {
  const changed = useSetup().of('tag_colors')
  const colors = computed(() => QR_COLORS.map((pair, at) => ({
    ink: changed.value[`ink_${at + 1}`] ?? pair.ink,
    paper: changed.value[`paper_${at + 1}`] ?? pair.paper,
    accent: changed.value[`accent_${at + 1}`] ?? pair.accent,
  })))
  return { colors, plain: computed<QrLook>(() => ({ ...DEFAULT_LOOK, ...colors.value[0] })) }
}
