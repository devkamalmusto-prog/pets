import { describe, expect, it } from 'vitest'
import { DEFAULT_LOOK, drawCode, fitWords, QR_COLORS, QR_CORNERS, QR_DOTS, QR_FRAMES } from '../layers/core/app/utils/qr-look'

const URL = 'https://pety.example/q/22RZHSR9'

/** How bright a colour looks, from 0 to 1. */
function light(hex: string) {
  const [red, green, blue] = [1, 3, 5].map(at => Number.parseInt(hex.slice(at, at + 2), 16) / 255).map(part => part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4) as [number, number, number]
  return 0.2126 * red + 0.7152 * green + 0.0722 * blue
}

describe('QR looks', () => {
  it('carries the same code in every look', () => {
    const sizes = QR_DOTS.flatMap(dots => QR_CORNERS.map(corners => drawCode(URL, { dots, corners, center: 'paw' }).size))
    expect(new Set(sizes).size).toBe(1)
  })

  it('stays small, since a page can show many of them', () => {
    for (const dots of QR_DOTS) expect(drawCode(URL, { dots, corners: 'soft', center: 'paw' }).dots.length).toBeLessThan(dots === 'diamond' ? 18_000 : 9_000)
  })

  it('hides few enough dots for the code to survive a picture', () => {
    const { hole, size } = drawCode(URL, DEFAULT_LOOK)
    // The strongest correction repairs up to 30 percent.
    expect((hole.size / size) ** 2).toBeLessThan(0.12)
    expect(drawCode(URL, { ...DEFAULT_LOOK, center: 'none' }).hole.size).toBe(0)
  })

  it('offers only colours a camera can read', () => {
    for (const { ink, paper } of QR_COLORS) expect((light(paper) + 0.05) / (light(ink) + 0.05)).toBeGreaterThan(7)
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
})
