import { describe, expect, it } from 'vitest'
import { lookStyle, rewrite } from '../layers/core/shared/utils/setup'
import { contrast } from '../layers/admin/app/utils/contrast'

describe('setup', () => {
  it('turns changed colours and sizes into one style rule', () => {
    expect(lookStyle({})).toBe('')
    expect(lookStyle({ mint_ink: '#112233', letters: 110 })).toBe('html:root{--color-mint-ink:#112233;font-size:110%}')
  })

  it('never lets a value close the rule or open another', () => {
    expect(lookStyle({ brand: 'red}body{display:none' })).toBe('')
  })

  it('rewrites a text without touching the original every visitor shares', () => {
    const original = { nav: { home: 'Home', lost: 'Lost' }, form: { save: 'Save' } }
    const changed = rewrite(original, { 'nav.home': 'Start', 'nav.mail': 'a@b.c' })
    expect(changed).toEqual({ nav: { home: 'Start', lost: 'Lost', mail: 'a{\'@\'}b.c' }, form: { save: 'Save' } })
    expect(original.nav.home).toBe('Home')
    expect(changed.form).toBe(original.form)
  })

  it('measures how readable a pair of colours is', () => {
    expect(contrast('#ffffff', '#000000')).toBeCloseTo(21, 1)
    expect(contrast('#ffffff', '#ffffff')).toBe(1)
  })
})
