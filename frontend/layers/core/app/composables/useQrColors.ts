import type { QrLook } from '#layers/core/shared/types/tags'

/** The colours offered for a code, as the team set them, and the look of a code nobody has designed yet. */
export function useQrColors() {
  const changed = useSetup().of('tag_colors')
  const set = (name: string, designed: string | null) => name in changed.value ? changed.value[name] as string | null : designed
  const colors = computed<QrPaint[]>(() => QR_COLORS.map((paint, at) => ({
    ink: set(`ink_${at + 1}`, paint.ink) ?? paint.ink,
    ink_2: set(`mix_${at + 1}`, paint.ink_2),
    paper: set(`paper_${at + 1}`, paint.paper) ?? paint.paper,
    accent: set(`accent_${at + 1}`, paint.accent) ?? paint.accent,
  })))
  return { colors, plain: computed<QrLook>(() => ({ ...DEFAULT_LOOK, ...colors.value[0] })) }
}
