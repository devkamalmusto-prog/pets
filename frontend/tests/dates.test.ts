import { afterEach, describe, expect, it, vi } from 'vitest'
import { dayFrom, fromMinute, minuteNow, toMinute } from '../layers/core/app/utils/dates'

/** The platform's clock is Syria's, whatever clock the reader's device or the server runs on. */
describe('dates', () => {
  afterEach(() => vi.useRealTimers())

  it('starts a new day at midnight in Syria', () => {
    vi.useFakeTimers({ now: new Date('2026-05-10T21:30:00Z') })
    expect(dayFrom()).toBe('2026-05-11')
    expect(dayFrom(-1)).toBe('2026-05-10')
    expect(minuteNow()).toBe('2026-05-11T00:30')
  })

  it('keeps a moment through an input and back', () => {
    expect(toMinute('2026-05-10T21:30:00Z')).toBe('2026-05-11T00:30')
    expect(new Date(fromMinute('2026-05-11T00:30')!).toISOString()).toBe('2026-05-10T21:30:00.000Z')
    expect(fromMinute('')).toBeNull()
  })
})
