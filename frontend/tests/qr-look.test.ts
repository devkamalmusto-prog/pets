import { describe, expect, it } from 'vitest'
import { DEFAULT_LOOK, drawCode, fitWords, isReadable, placeWords, QR_BLENDS, QR_COLORS, QR_CORNERS, QR_DOTS, QR_FRAMES, QR_PUPILS, surpriseLook } from '../layers/core/app/utils/qr-look'
import type { QrBlend, QrLook } from '../layers/core/shared/types/tags'

const URL = 'https://pety.example/q/22RZHSR9'
const draw = (look: Partial<QrLook>) => drawCode(URL, { ...DEFAULT_LOOK, ...look })
/** How many dots were drawn, whatever their form. */
const count = (look: Partial<QrLook>) => draw({ dots: 'round', ...look }).dots.join('').split('M').length

describe('QR looks', () => {
  it('carries the same code in every look', () => {
    const sizes = QR_DOTS.flatMap(dots => QR_CORNERS.flatMap(corners => QR_PUPILS.map(pupils => draw({ dots, corners, pupils }).size)))
    expect(new Set(sizes).size).toBe(1)
  })

  it('stays small, since a page can show many of them', () => {
    for (const dots of QR_DOTS) expect(draw({ dots }).dots[0]!.length).toBeLessThan(['heart', 'star'].includes(dots) ? 40_000 : 30_000)
  })

  it('throws many colours over the dots without losing one', () => {
    const colors = { ink_2: '#a3173c', ink_3: '#0b5f47', ink_4: '#123c69' }
    const thrown = draw({ dots: 'round', blend: 'confetti', ...colors })
    expect(thrown.dots).toHaveLength(4)
    expect(thrown.dots.every(Boolean)).toBe(true)
    expect(count({ blend: 'confetti', ...colors })).toBe(count({}))
    for (const blend of Object.keys(QR_BLENDS) as QrBlend[]) if (blend !== 'confetti') expect(draw({ blend, ...colors }).dots).toHaveLength(1)
  })

  it('knows what a camera cannot read', () => {
    expect(isReadable(DEFAULT_LOOK)).toBe(true)
    for (const paint of QR_COLORS) expect(isReadable({ ...DEFAULT_LOOK, ...paint })).toBe(true)
    expect(isReadable({ ...DEFAULT_LOOK, ink_3: '#ffd54a' })).toBe(false)
    expect(isReadable({ ...DEFAULT_LOOK, paper_2: '#3e0a69' })).toBe(false)
    // A picture shows through a thin ground, so the same colour needs more of it.
    const over = { ...DEFAULT_LOOK, ink: '#8b5a00', backdrop: { id: 'a', url: '/a.webp' } as QrLook['backdrop'] }
    expect(isReadable({ ...over, veil: 100 })).toBe(true)
    expect(isReadable({ ...over, veil: 70 })).toBe(false)
  })

  it('surprises only with looks a camera reads', () => {
    for (let at = 0; at < 200; at++) expect(isReadable({ ...DEFAULT_LOOK, ...surpriseLook(QR_COLORS) })).toBe(true)
  })

  it('hides few enough dots for the code to survive a picture', () => {
    // The strongest correction repairs up to 30 percent.
    for (const center_size of ['small', 'medium', 'large'] as const) {
      const { hole, size } = draw({ center_size })
      expect((hole.size / size) ** 2).toBeLessThan(0.12)
    }
    expect(draw({ center: 'none' }).hole.size).toBe(0)
  })

  it('keeps the code inside every shape', () => {
    for (const { box, code } of Object.values(QR_FRAMES)) {
      expect(code[0] + code[2]).toBeLessThan(box[0])
      expect(code[1] + code[2]).toBeLessThan(box[1])
    }
  })

  it('shrinks long words until they fit', () => {
    const frame = QR_FRAMES.bone.words
    expect(fitWords('لونا', frame)).toEqual({ lines: ['لونا'], size: frame[3] })
    const long = fitWords('Princess Annabella The Third', frame)
    expect(long.lines.length).toBeLessThanOrEqual(frame[4])
    expect(long.size).toBeLessThan(frame[3])
  })
  it('puts a phone number under the name, inside every shape', () => {
    for (const { box, words } of Object.values(QR_FRAMES)) {
      const lines = placeWords('لونا', '0944 123 456', words)
      expect(lines).toHaveLength(2)
      expect(lines[1]!.y).toBeGreaterThan(lines[0]!.y)
      expect(lines[1]!.y).toBeLessThan(box[1] - 4)
    }
  })
})
