import { encode } from 'uqr'
import type { QrCenter, QrCorners, QrDots, QrLook, QrShape } from '#layers/core/shared/types/tags'

/** The look of a code nobody has designed yet. */
export const DEFAULT_LOOK: QrLook = { shape: 'card', dots: 'round', corners: 'soft', center: 'paw', ink: '#3e0a69', paper: '#ffffff', accent: '#4dc09c', caption: null }

export const QR_SHAPES: Record<QrShape, string> = { card: 'id-card', round: 'circle-dot', bone: 'bone', bracelet: 'link', heart: 'heart', house: 'house' }
export const QR_DOTS: QrDots[] = ['square', 'round', 'soft', 'diamond']
export const QR_CORNERS: QrCorners[] = ['square', 'soft', 'round']
export const QR_CENTERS: Record<QrCenter, string> = { none: 'ban', paw: 'paw-print', species: 'cat', photo: 'camera', brand: 'house-heart' }

/** Colours that a camera reads easily and that look good on a collar. */
export const QR_COLORS: Pick<QrLook, 'ink' | 'paper' | 'accent'>[] = [
  { ink: '#3e0a69', paper: '#ffffff', accent: '#4dc09c' },
  { ink: '#0b5f47', paper: '#f2fbf7', accent: '#7c3aed' },
  { ink: '#a3173c', paper: '#fff7f9', accent: '#f0a23c' },
  { ink: '#123c69', paper: '#f4f9ff', accent: '#f0a23c' },
  { ink: '#7d4300', paper: '#fff8ec', accent: '#c4204a' },
  { ink: '#1b1b1f', paper: '#ffffff', accent: '#4dc09c' },
]

const EYE = 7

/** Rounded square as a path. */
const box = (x: number, y: number, size: number, round: number) =>
  `M${x + round} ${y}h${size - 2 * round}a${round} ${round} 0 0 1 ${round} ${round}v${size - 2 * round}a${round} ${round} 0 0 1 ${-round} ${round}h${2 * round - size}a${round} ${round} 0 0 1 ${-round} ${-round}v${2 * round - size}a${round} ${round} 0 0 1 ${round} ${-round}z`

/** The pen each kind of dot is drawn with. Short strokes keep the picture ten times smaller than outlines. */
const PENS: Record<Exclude<QrDots, 'diamond'>, { width: number, cap: 'butt' | 'round' }> = {
  square: { width: 1, cap: 'butt' },
  round: { width: 1, cap: 'round' },
  soft: { width: 1, cap: 'round' },
}

/** Draws a code as three paths: the dots, the three corner frames and their hearts. */
export function drawCode(value: string, look: Pick<QrLook, 'dots' | 'corners' | 'center'>) {
  // A picture in the middle hides some dots, so the code carries more spare ones.
  const { data, size } = encode(value, { ecc: look.center === 'none' ? 'Q' : 'H', border: 0 })
  const hole = look.center === 'none' ? 0 : Math.floor(size * 0.26) | 1
  const from = (size - hole) / 2
  const eyes = [[0, 0], [size - EYE, 0], [0, size - EYE]] as const
  const free = (x: number, y: number) => !eyes.some(([ex, ey]) => x >= ex && x < ex + EYE && y >= ey && y < ey + EYE)
    && !(hole && x >= from && x < from + hole && y >= from && y < from + hole)
  const on = (x: number, y: number) => !!data[y]?.[x] && free(x, y)

  const pen = look.dots === 'diamond' ? null : PENS[look.dots]
  let dots = ''
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      if (!on(x, y)) continue
      if (!pen) {
        dots += `M${x + 0.5} ${y - 0.06}l.56 .56-.56 .56-.56-.56z`
        continue
      }
      // Neighbours in a row melt into one bar, except round dots.
      const start = x
      while (look.dots !== 'round' && on(x + 1, y)) x++
      dots += look.dots === 'square' ? `M${start} ${y + 0.5}h${x - start + 1}` : `M${start + 0.5} ${y + 0.5}h${x - start || 0.01}`
    }
  }

  const round = { square: 0, soft: 2, round: 3.5 }[look.corners]
  const inner = Math.max(0, round - 1)
  const heart = { square: 0, soft: 0.9, round: 1.5 }[look.corners]
  return {
    size,
    hole: { from, size: hole },
    dots,
    pen,
    frames: eyes.map(([x, y]) => box(x, y, EYE, round) + box(x + 1, y + 1, EYE - 2, inner)).join(''),
    hearts: eyes.map(([x, y]) => box(x + 2, y + 2, 3, heart)).join(''),
  }
}

interface Frame {
  /** Width and height of the drawing. */
  box: [number, number]
  path: string
  /** Where the code sits: its corner and side. */
  code: [number, number, number]
  /** Where the words sit: middle, first line, widest line, letter size, most lines. */
  words: [x: number, y: number, width: number, size: number, lines: number]
  /** A paw as an ornament: corner and side. */
  paw?: [number, number, number]
  /** Holes for a ring or a buckle. */
  holes?: [x: number, y: number, radius: number][]
}

const circle = (x: number, y: number, r: number) => `M${x - r} ${y}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0z`

export const QR_FRAMES: Record<QrShape, Frame> = {
  card: { box: [132, 164], path: 'M18 4H114A14 14 0 0 1 128 18V146A14 14 0 0 1 114 160H18A14 14 0 0 1 4 146V18A14 14 0 0 1 18 4Z', code: [18, 18, 96], words: [66, 142, 104, 17, 1] },
  round: { box: [184, 184], path: circle(92, 92, 88), code: [44, 34, 96], words: [92, 153, 92, 14, 1], holes: [[92, 16, 4.5]] },
  heart: { box: [224, 208], path: 'M112 202C72 174 6 132 6 70C6 32 34 8 66 8C88 8 104 20 112 36C120 20 136 8 158 8C190 8 218 32 218 70C218 132 152 174 112 202Z', code: [66, 48, 92], words: [112, 162, 80, 13, 1] },
  house: { box: [156, 206], path: 'M78 6L150 66V190A12 12 0 0 1 138 202H18A12 12 0 0 1 6 190V66Z', code: [30, 72, 96], words: [78, 189, 120, 15, 1], paw: [64, 34, 28] },
  bone: { box: [304, 184], path: 'M93 34H211A46 46 0 1 1 272.8 92A46 46 0 1 1 211 150H93A46 46 0 1 1 31.2 92A46 46 0 1 1 93 34Z', code: [104, 44, 96], words: [238, 92, 60, 17, 3], paw: [45, 70, 44] },
  bracelet: { box: [560, 124], path: 'M24 24H176C196 24 200 5 220 5H340C360 5 364 24 384 24H536A20 20 0 0 1 556 44V80A20 20 0 0 1 536 100H384C364 100 360 119 340 119H220C200 119 196 100 176 100H24A20 20 0 0 1 4 80V44A20 20 0 0 1 24 24Z', code: [232, 14, 96], words: [452, 66, 128, 22, 2], paw: [128, 40, 44], holes: [[28, 62, 6], [60, 62, 6], [92, 62, 6]] },
}

/** Printed widths in millimetres: one for a small collar, one for a large one. */
export const QR_SIZES: Record<QrShape, [number, number]> = { card: [32, 45], round: [34, 46], heart: [42, 54], house: [34, 46], bone: [58, 76], bracelet: [130, 170] }

/** Breaks a short text into lines, and shrinks the letters when it is still too long. */
export function fitWords(text: string, [,, width, size, most]: Frame['words']) {
  const wide = (line: string, letters: number) => line.length * letters * 0.56
  const lines: string[] = []
  for (const word of text.trim().split(/\s+/)) {
    const last = lines.at(-1)
    if (last !== undefined && (lines.length >= most || wide(`${last} ${word}`, size) <= width)) lines[lines.length - 1] = `${last} ${word}`
    else lines.push(word)
  }
  const longest = Math.max(...lines.map(line => wide(line, size)), 1)
  return { lines, size: Math.min(size, size * width / longest) }
}
