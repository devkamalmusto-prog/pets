import { globSync, readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { DOOR_LINKS, MENU_LINKS } from '../layers/core/app/utils/links'

type Words = { [key: string]: string | Words }

/** Every message of every layer as one flat list. */
function words(language: string) {
  const flat = new Map<string, string>()
  const walk = (node: Words, path: string) => Object.entries(node).forEach(([key, value]) => {
    if (typeof value === 'string') flat.set(path + key, value)
    else walk(value, `${path}${key}.`)
  })
  globSync(`layers/*/i18n/locales/${language}.json`).forEach(file => walk(JSON.parse(readFileSync(file, 'utf8')) as Words, ''))
  return flat
}

const [ar, en] = [words('ar'), words('en')]
const slots = (text: string) => [...new Set(text.match(/\{\w+\}/g))].sort()
const sources = globSync('{layers,app}/**/*.{vue,ts}').map(file => ({ file, code: readFileSync(file, 'utf8') }))

describe('words', () => {
  it('names every place a menu or the first page can show', () => {
    const places = [...Object.keys(DOOR_LINKS).map(key => `home.doors.${key}`), ...Object.values(MENU_LINKS).flatMap(menu => Object.keys(menu)).map(key => `nav.${key}`)]
    expect(places.filter(key => !ar.has(key))).toEqual([])
  })

  it('has every message in both languages', () => {
    expect([...ar.keys()].sort()).toEqual([...en.keys()].sort())
  })

  it('keeps the same slots in both languages', () => {
    // A plural such as "one pet | two pets | {n} pets" may leave the number out of some forms.
    const broken = [...ar].filter(([key, text]) => slots(text).join() !== slots(en.get(key) ?? '').join())
    expect(broken.map(([key]) => key)).toEqual([])
  })

  it('gives Arabic its four plural forms and English its two', () => {
    const forms = (text: string) => text.split(' | ').length
    const plural = [...ar].filter(([key, text]) => forms(text) > 1 || forms(en.get(key)!) > 1)
    expect(plural.filter(([key, text]) => forms(text) !== 4 || forms(en.get(key)!) !== 2).map(([key]) => key)).toEqual([])
  })

  it('finds every message the code asks for', () => {
    const missing = sources.flatMap(({ file, code }) => [...code.matchAll(/\bt\([^()`]*?'([a-z_]+(?:\.\w+)+)'/g)].map(match => match[1]!).filter(key => !ar.has(key)).map(key => `${file}: ${key}`))
    expect(missing).toEqual([])
  })

  it('writes no text inside the code', () => {
    const inline = sources.filter(({ file, code }) => /[\u0600-\u06FF]/.test(code.replace(/\/\*[\s\S]*?\*\/|<!--[\s\S]*?-->|\/\/.*/g, '')) && !file.includes('.config'))
    expect(inline.map(({ file }) => file)).toEqual([])
  })
})
