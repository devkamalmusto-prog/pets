import { encode } from 'uqr'
import type { QrBlend, QrCenter, QrCorners, QrDots, QrLine, QrLook, QrOrnament, QrPupils, QrShape } from '#layers/core/shared/types/tags'

/** The look of a code nobody has designed yet. */
export const DEFAULT_LOOK: QrLook = {
  shape: 'card', line: 'thin', ornament: 'paw', dots: 'round', corners: 'soft', pupils: 'soft',
  ink: '#3e0a69', ink_2: null, ink_3: null, ink_4: null, blend: 'slant', eye: null, pupil: null,
  paper: '#ffffff', paper_2: null, accent: '#4dc09c', accent_2: null, lettering: null,
  center: 'paw', center_size: 'medium', center_edge: 'round', veil: 90, caption: null, note: null, picture: null, backdrop: null,
}

export const QR_SHAPES: Record<QrShape, string> = { card: 'id-card', round: 'circle-dot', bone: 'bone', bracelet: 'link', heart: 'heart', house: 'house', cat: 'cat', paw: 'paw-print', fish: 'fish', shield: 'shield', capsule: 'badge-check' }
export const QR_LINES: Record<QrLine, string> = { thin: 'minus', thick: 'square', dashed: 'scissors', none: 'ban' }
export const QR_ORNAMENTS: Record<QrOrnament, string> = { paw: 'paw-print', bone: 'bone', heart: 'heart', star: 'star', fish: 'fish', none: 'ban' }
export const QR_DOTS: QrDots[] = ['square', 'round', 'soft', 'bars', 'diamond', 'leaf', 'heart', 'star']
export const QR_CORNERS: QrCorners[] = ['square', 'soft', 'round', 'leaf']
export const QR_PUPILS: QrPupils[] = ['square', 'soft', 'round', 'diamond', 'heart', 'star']
export const QR_CENTERS: Record<QrCenter, string> = { none: 'ban', paw: 'paw-print', species: 'cat', photo: 'camera', picture: 'image', brand: 'house-heart' }
export const QR_SIZES_OF_CENTER = { small: 0.2, medium: 0.26, large: 0.32 } as const
export const QR_BLENDS: Record<QrBlend, string> = { slant: 'trending-up', down: 'arrow-down', across: 'arrow-left-right', ring: 'target', confetti: 'party-popper' }
export const QR_VEILS = [100, 90, 80, 70]

/** The colours of one ready look. */
export type QrPaint = Pick<QrLook, 'ink' | 'ink_2' | 'paper' | 'accent'>

/** Colours that a camera reads easily and that look good on a collar. */
export const QR_COLORS: QrPaint[] = [
  { ink: '#3e0a69', paper: '#ffffff', accent: '#4dc09c', ink_2: null },
  { ink: '#0b5f47', paper: '#f2fbf7', accent: '#7c3aed', ink_2: null },
  { ink: '#a3173c', paper: '#fff7f9', accent: '#f0a23c', ink_2: null },
  { ink: '#123c69', paper: '#f4f9ff', accent: '#f0a23c', ink_2: null },
  { ink: '#7d4300', paper: '#fff8ec', accent: '#c4204a', ink_2: null },
  { ink: '#1b1b1f', paper: '#ffffff', accent: '#4dc09c', ink_2: null },
  { ink: '#5b1a99', paper: '#fff9fe', accent: '#f0a23c', ink_2: '#c2185b' },
  { ink: '#0b5f7a', paper: '#f3fcff', accent: '#4dc09c', ink_2: '#5b21b6' },
  { ink: '#9a3412', paper: '#fffaf3', accent: '#f5b83d', ink_2: '#be123c' },
  { ink: '#14532d', paper: '#f8fff4', accent: '#f0a23c', ink_2: '#0e6a85' },
]

export const inksOf = (look: Pick<QrLook, 'ink' | 'ink_2' | 'ink_3' | 'ink_4'>) => [look.ink, look.ink_2, look.ink_3, look.ink_4].filter(Boolean) as string[]

/** Phone cameras need dark dots on a light ground, this many times darker. */
const MIN_CONTRAST = 4.5
function luminance(hex: string, part = 1) {
  const [red, green, blue] = [1, 3, 5].map((at) => {
    const value = Number.parseInt(hex.slice(at, at + 2), 16) * part / 255
    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4
  }) as [number, number, number]
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

/** Whether a camera can tell every dark colour from every ground. The API holds the same rule. */
export function isReadable(look: QrLook) {
  const veil = look.backdrop ? look.veil / 100 : 1
  const grounds = [look.paper, look.paper_2].filter(Boolean).map(paper => luminance(paper!, veil) + 0.05)
  return [...inksOf(look), look.eye, look.pupil].filter(Boolean).every(ink => grounds.every(ground => ground / (luminance(ink!) + 0.05) >= MIN_CONTRAST))
}

const EYE = 7

type Radii = [topLeft: number, topRight: number, bottomRight: number, bottomLeft: number]
const even = (round: number): Radii => [round, round, round, round]
const turn = (round: number, dx: number, dy: number) => round ? `a${round} ${round} 0 0 1 ${dx} ${dy}` : ''

/** A square with rounded corners as a path. */
const box = (x: number, y: number, size: number, [a, b, c, d]: Radii) =>
  `M${x + a} ${y}h${size - a - b}${turn(b, b, b)}v${size - b - c}${turn(c, -c, c)}h${c + d - size}${turn(d, -d, -d)}v${d + a - size}${turn(a, a, -a)}z`

/** A closed form around a middle, written as short steps so that hundreds of them stay light. */
const steps = (...points: (string | number)[]) => points.map(step => typeof step === 'string' ? step : step.toFixed(2).replace(/^(-?)0\./, '$1.')).join(' ').replace(/ ?([a-z]) ?/g, '$1').replace(/ -/g, '-')
/** A star with five points. */
function star(radius: number, waist: number) {
  const points = Array.from({ length: 10 }, (_, at) => {
    const [reach, angle] = [at % 2 ? radius * waist : radius, at * Math.PI / 5]
    return [Math.sin(angle) * reach, -Math.cos(angle) * reach] as const
  })
  const sides = points.slice(1).flatMap(([x, y], at) => [x - points[at]![0], y - points[at]![1]])
  return steps('m', ...points[0]!, 'l', ...sides, 'z')
}
const heart = (size: number) => steps('m', 0, size / 2, 'c', ...[-0.66, -0.48, -0.5, -1.06, 0, -0.76].map(step => step * size), 'c', ...[0.5, -0.3, 0.66, 0.28, 0, 0.76].map(step => step * size), 'z')

/** Dots that are drawn one by one, each around the middle of its own square. */
export const QR_STAMPS: Partial<Record<QrDots, string>> = {
  diamond: 'm0-.63l.63 .63-.63 .63-.63-.63z',
  leaf: 'm-.5-.5h.5a.5 .5 0 0 1 .5 .5v.5h-.5a.5 .5 0 0 1-.5-.5z',
  heart: heart(1.14),
  star: star(0.66, 0.6),
}
export const QR_EYES: Record<QrCorners, [outer: Radii, inner: Radii]> = {
  square: [even(0), even(0)],
  soft: [even(2), even(1)],
  round: [even(3.1), even(2.1)],
  leaf: [[2.5, 0, 2.5, 0], [1.2, 0, 1.2, 0]],
}
/** What sits inside a corner, around its middle. */
export const QR_HEARTS: Record<QrPupils, string> = {
  square: 'm-1.5-1.5h3v3h-3z',
  soft: 'm-.6-1.5h1.2a.9 .9 0 0 1 .9 .9v1.2a.9 .9 0 0 1-.9 .9h-1.2a.9 .9 0 0 1-.9-.9v-1.2a.9 .9 0 0 1 .9-.9z',
  round: 'm-1.5 0a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0-3 0z',
  diamond: 'm0-1.9q1.12 .78 1.9 1.9-.78 1.12-1.9 1.9-1.12-.78-1.9-1.9.78-1.12 1.9-1.9z',
  heart: heart(3.5),
  star: star(2.15, 0.62),
}

/** Draws a code as paths: the dots of each colour, the three corner frames and what is inside them. */
export function drawCode(value: string, look: Pick<QrLook, 'dots' | 'corners' | 'pupils' | 'center' | 'center_size' | 'blend' | 'ink' | 'ink_2' | 'ink_3' | 'ink_4'>) {
  // A picture in the middle hides some dots, so the code carries more spare ones.
  const { data, size } = encode(value, { ecc: look.center === 'none' ? 'Q' : 'H', border: 0 })
  const hole = look.center === 'none' ? 0 : Math.floor(size * QR_SIZES_OF_CENTER[look.center_size]) | 1
  const from = (size - hole) / 2
  const eyes = [[0, 0], [size - EYE, 0], [0, size - EYE]] as const
  const free = (x: number, y: number) => !eyes.some(([ex, ey]) => x >= ex && x < ex + EYE && y >= ey && y < ey + EYE)
    && !(hole && x >= from && x < from + hole && y >= from && y < from + hole)
  const on = (x: number, y: number) => !!data[y]?.[x] && free(x, y)

  const stamp = QR_STAMPS[look.dots]
  const standing = look.dots === 'bars'
  /** Colours thrown over the dots. Any other blend is one paint for all of them. */
  const layers = Array.from({ length: look.blend === 'confetti' ? inksOf(look).length : 1 }, () => '')
  for (let line = 0; line < size; line++) {
    for (let at = 0; at < size; at++) {
      const start = at
      const isOn = (step: number) => standing ? on(line, step) : on(step, line)
      if (!isOn(at)) continue
      const [x, y] = standing ? [line, start] : [start, line]
      const layer = (x * 7 + y * 13 + (x * y) % 5) % layers.length
      if (stamp) {
        layers[layer] += `M${x + 0.5} ${y + 0.5}${stamp}`
        continue
      }
      // Neighbours melt into one bar, except round dots.
      while (look.dots !== 'round' && isOn(at + 1)) at++
      const long = at - start
      layers[layer] += look.dots === 'square' ? `M${x} ${y + 0.5}h${long + 1}` : `M${x + 0.5} ${y + 0.5}${standing ? 'v' : 'h'}${long || 0.01}`
    }
  }

  const [outer, inner] = QR_EYES[look.corners]
  return {
    size,
    hole: { from, size: hole },
    dots: layers,
    /** Short strokes keep the picture ten times smaller than outlines. */
    pen: stamp ? null : { width: 1, cap: look.dots === 'square' ? 'butt' as const : 'round' as const },
    frames: eyes.map(([x, y]) => box(x, y, EYE, outer) + box(x + 1, y + 1, EYE - 2, inner)).join(''),
    pupils: eyes.map(([x, y]) => `M${x + EYE / 2} ${y + EYE / 2}${QR_HEARTS[look.pupils]}`).join(''),
  }
}

type Place = [x: number, y: number, width: number, size: number, lines: number]
interface Frame {
  /** Width and height of the drawing. */
  box: [number, number]
  path: string
  /** Where the code sits: its corner and side. */
  code: [number, number, number]
  /** Where the words sit: middle, first line, widest line, letter size, most lines. */
  words: Place
  /** Where an ornament sits: corner and side. */
  ornament?: [number, number, number]
  /** Holes for a ring or a buckle. */
  holes?: [x: number, y: number, radius: number][]
}

const circle = (x: number, y: number, r: number) => `M${x - r} ${y}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0z`

export const QR_FRAMES: Record<QrShape, Frame> = {
  card: { box: [132, 164], path: 'M18 4H114A14 14 0 0 1 128 18V146A14 14 0 0 1 114 160H18A14 14 0 0 1 4 146V18A14 14 0 0 1 18 4Z', code: [18, 18, 96], words: [66, 142, 104, 17, 1] },
  round: { box: [184, 184], path: circle(92, 92, 88), code: [44, 34, 96], words: [92, 153, 92, 14, 1], holes: [[92, 16, 4.5]] },
  heart: { box: [224, 208], path: 'M112 202C72 174 6 132 6 70C6 32 34 8 66 8C88 8 104 20 112 36C120 20 136 8 158 8C190 8 218 32 218 70C218 132 152 174 112 202Z', code: [66, 48, 92], words: [112, 162, 80, 13, 1] },
  house: { box: [156, 206], path: 'M78 6L150 66V190A12 12 0 0 1 138 202H18A12 12 0 0 1 6 190V66Z', code: [30, 70, 96], words: [78, 187, 120, 15, 1], ornament: [64, 34, 28] },
  cat: { box: [196, 208], path: 'M22 10L70 44Q98 36 126 44L174 10Q186 44 186 92V124A88 78 0 0 1 10 124V92Q10 44 22 10Z', code: [50, 58, 96], words: [98, 174, 96, 15, 1] },
  paw: { box: [232, 240], path: 'M116 34.8A32 38 0 0 1 176.2 60.6A34 38 0 1 1 208 127.6C222 150 226 174 222 194C216 221 194 234 164 234C146 234 132 228 116 228C100 228 86 234 68 234C38 234 16 221 10 194C6 174 10 150 24 127.6A34 38 0 1 1 55.8 60.6A32 38 0 0 1 116 34.8Z', code: [70, 98, 92], words: [116, 209, 110, 14, 1] },
  fish: { box: [304, 170], path: 'M6 85C30 30 80 7 130 7C176 7 212 32 236 62L276 24C286 15 298 22 295 36C289 62 289 108 295 134C298 148 286 155 276 146L236 108C212 138 176 163 130 163C80 163 30 140 6 85Z', code: [62, 37, 96], words: [198, 85, 58, 15, 3], ornament: [250, 71, 28] },
  shield: { box: [164, 204], path: 'M82 5L154 28V104C154 152 122 184 82 199C42 184 10 152 10 104V28Z', code: [36, 34, 92], words: [82, 151, 92, 14, 1] },
  capsule: { box: [124, 236], path: 'M62 4A58 58 0 0 1 120 62V174A58 58 0 0 1 4 174V62A58 58 0 0 1 62 4Z', code: [16, 58, 92], words: [62, 174, 90, 14, 1], ornament: [49, 193, 26], holes: [[62, 24, 6]] },
  bone: { box: [304, 184], path: 'M93 34H211A46 46 0 1 1 272.8 92A46 46 0 1 1 211 150H93A46 46 0 1 1 31.2 92A46 46 0 1 1 93 34Z', code: [104, 44, 96], words: [238, 92, 60, 17, 3], ornament: [45, 70, 44] },
  bracelet: { box: [560, 124], path: 'M24 24H176C196 24 200 5 220 5H340C360 5 364 24 384 24H536A20 20 0 0 1 556 44V80A20 20 0 0 1 536 100H384C364 100 360 119 340 119H220C200 119 196 100 176 100H24A20 20 0 0 1 4 80V44A20 20 0 0 1 24 24Z', code: [232, 14, 96], words: [452, 62, 128, 22, 2], ornament: [128, 40, 44], holes: [[28, 62, 6], [60, 62, 6], [92, 62, 6]] },
}

/** Printed widths in millimetres: one for a small collar, one for a large one. */
export const QR_SIZES: Record<QrShape, [number, number]> = { card: [32, 45], round: [34, 46], heart: [42, 54], house: [34, 46], cat: [36, 48], paw: [44, 58], fish: [58, 76], shield: [34, 46], capsule: [26, 34], bone: [58, 76], bracelet: [130, 170] }

/** Breaks a short text into lines, and shrinks the letters when it is still too long. */
export function fitWords(text: string, [,, width, size, most]: Place) {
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

/** The name and a smaller line under it, such as a phone number, each with its place. */
export function placeWords(name: string, note: string | null, place: Place) {
  const [x, y, width, size, most] = place
  const title = fitWords(name, place)
  const under = note ? fitWords(note, [x, y, width, size * 0.66, 1]) : null
  const step = title.size * 1.25
  // One line stands on its base. Many lines, or a line with a note, keep their middle.
  const tall = (title.lines.length - 1) * step + (under ? under.size * 1.45 : 0)
  const first = most > 1 ? y - tall / 2 + title.size * 0.34 : y - (under ? size * 0.34 : 0)
  const lines = title.lines.map((text, at) => ({ text, x, y: first + at * step, size: title.size }))
  return under ? [...lines, { text: under.lines[0]!, x, y: lines.at(-1)!.y + under.size * 1.45, size: under.size }] : lines
}

const any = <T>(list: readonly T[]) => list[Math.floor(Math.random() * list.length)]!
/** A look put together by chance, always one that a camera reads. */
export function surpriseLook(paints: QrPaint[]): Omit<QrLook, 'caption' | 'note' | 'picture' | 'backdrop' | 'center' | 'veil'> {
  const paint = any(paints)
  return {
    ...paint, ink_3: null, ink_4: null, eye: any([null, paint.ink]), pupil: paint.ink_2, paper_2: null, accent_2: any([null, paint.ink]), lettering: null,
    shape: any(Object.keys(QR_SHAPES) as QrShape[]), line: any(['thin', 'thick', 'dashed'] as const), ornament: any(['paw', 'bone', 'heart', 'star', 'fish'] as const),
    dots: any(QR_DOTS), corners: any(QR_CORNERS), pupils: any(QR_PUPILS), blend: any(Object.keys(QR_BLENDS) as QrBlend[]), center_size: 'medium', center_edge: any(['round', 'soft'] as const),
  }
}
