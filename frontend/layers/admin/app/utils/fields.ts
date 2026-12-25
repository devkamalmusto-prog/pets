import type { ReferenceField } from '#layers/admin/shared/types/admin'

const EMPTY: Partial<Record<ReferenceField['type'], unknown>> = { toggle: false, choices: [], order: [], number: null, money: null, date: null, pin: null, reference: null, choice: null, picture: null }
const isSpoken = (field: ReferenceField) => field.type.startsWith('translated')

/** What a form of described fields starts with: the saved values, or an empty one of the right kind. */
export const filledFields = (fields: ReferenceField[], saved: Record<string, unknown> | null) => Object.fromEntries(fields.map(field => [
  field.name,
  saved?.[field.name] ?? (isSpoken(field) ? {} : !saved && field.default !== undefined ? field.default : field.type in EMPTY ? structuredClone(EMPTY[field.type]) : ''),
]))

/** Texts in two languages and switches have checks of their own. */
export const plainRequired = (fields: ReferenceField[]) => fields.filter(field => field.required && field.type !== 'toggle' && !isSpoken(field)).map(field => field.name)

/** Whether every text that must be there is written in both languages. */
export const spokenInFull = (fields: ReferenceField[], values: Record<string, unknown>) => fields.filter(field => field.required && isSpoken(field))
  .every(field => ['ar', 'en'].every(code => (values[field.name] as Record<string, string> | null)?.[code]?.trim()))
