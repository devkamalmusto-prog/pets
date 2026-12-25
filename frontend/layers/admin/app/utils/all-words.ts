import type { Spoken, Word, Wording } from '#layers/admin/shared/types/control'

type Tree = { [key: string]: Tree | string }

/** The language files of the site and of the phone app, loaded only when the words page opens. */
const FILES = import.meta.glob<string>(['../../../*/i18n/locales/*.json', '../../i18n/phone/*.json'], { query: '?raw', import: 'default' })

const flat = (tree: Tree, at = ''): [string, string][] => Object.entries(tree).flatMap(([key, value]) => typeof value === 'string' ? [[at + key, value] as [string, string]] : flat(value, `${at}${key}.`))
/** A plain "@" is stored as a letter, because the sign alone links to another text. */
const readable = (text: string) => text.replaceAll('{\'@\'}', '@')

async function screens(): Promise<Record<string, Spoken>> {
  const found: Record<string, Spoken> = {}
  await Promise.all(Object.entries(FILES).map(async ([path, load]) => {
    const language = path.endsWith('/ar.json') ? 'ar' : 'en'
    for (const [key, text] of flat(JSON.parse(await load()) as Tree)) (found[key] ??= {})[language] = readable(text)
  }))
  return found
}

/** Every text of the platform in one list, with what the team made of it. */
export async function allWords({ originals, edits }: Wording): Promise<Word[]> {
  const of = (scope: Word['scope'], texts: Record<string, Spoken>) => Object.keys(texts).sort().map(key => ({ scope, key, original: texts[key]!, edit: edits[scope][key] }))
  return [...of('ui', await screens()), ...of('api', originals)]
}

/** Names and numbers a text leaves room for: {name} on the screens, :name in messages. */
export const placesIn = (text = '') => [...new Set(text.match(/\{\w+\}|:[a-z_]+/gi) ?? [])]
