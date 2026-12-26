import type { Address } from '#layers/core/shared/types/api'

const DAY = 86_400_000
const STEPS: [Intl.RelativeTimeFormatUnit, number][] = [['year', 365 * DAY], ['month', 30 * DAY], ['week', 7 * DAY], ['day', DAY], ['hour', DAY / 24], ['minute', DAY / 1440]]

/** Dates, ages, numbers and places in the reader's language, with the same digits everywhere. */
export function useFormat() {
  const { locale, t } = useI18n()
  const now = useNow()
  const tag = computed(() => locale.value === 'ar' ? 'ar-SY-u-nu-latn' : 'en-GB')
  /** A plain date stands for its noon, so no time zone can move it to another day. */
  const parse = (value: string) => new Date(value.length === 10 ? `${value}T12:00:00Z` : value.replace(' ', 'T').replace(/([+-]\d\d)$/, '$1:00'))
  const show = (value: string, options: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat(tag.value, { timeZone: TIME_ZONE, ...options }).format(parse(value))

  /** A few words in one line: "Damascus, Mazzeh". */
  const join = (words: (string | null | undefined)[]) => words.filter(Boolean).join(t('common.comma'))

  const date = (value: string | null | undefined, style: 'medium' | 'long' = 'long') =>
    value ? show(value, { day: 'numeric', month: style === 'long' ? 'long' : 'short', year: 'numeric' }) : ''

  function ago(value: string) {
    const distance = parse(value).getTime() - now.value
    const [unit, size] = STEPS.find(([, step]) => Math.abs(distance) >= step) ?? ['minute', DAY / 1440]
    return Math.abs(distance) < DAY / 1440 ? t('time.now') : new Intl.RelativeTimeFormat(tag.value, { numeric: 'auto' }).format(Math.round(distance / size), unit)
  }

  function age(birth: string | null | undefined, estimated = false) {
    if (!birth) return t('pet.unknown')
    const [year, month, day] = birth.split('-').map(Number) as [number, number, number]
    const [thisYear, thisMonth, today] = dayFrom().split('-').map(Number) as [number, number, number]
    const months = Math.max(0, (thisYear - year) * 12 + thisMonth - month - (today < day ? 1 : 0))
    const text = months >= 12 ? t('time.years', { n: Math.floor(months / 12) }, Math.floor(months / 12)) : months ? t('time.months', { n: months }, months) : t('time.newborn')
    return estimated ? t('time.about', { age: text }) : text
  }

  return {
    date,
    ago,
    age,
    clock: (value: string) => show(value, { hour: 'numeric', minute: '2-digit' }),
    parts: (value: string) => ({ day: show(value, { day: 'numeric' }).replace(/\D/g, ''), month: show(value, { month: 'short' }) }),
    day: (value: string) => show(value, { weekday: 'long', day: 'numeric', month: 'long' }),
    time: (value: string) => show(value, { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }),
    number: (value: number, digits = 1) => new Intl.NumberFormat(tag.value, { maximumFractionDigits: digits }).format(value),
    weight: (value: number | null | undefined) => value ? t('unit.kg', { n: new Intl.NumberFormat(tag.value, { maximumFractionDigits: 2 }).format(value) }) : t('pet.unknown'),
    usd: (value: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: Number.isInteger(value) ? 0 : 2 }).format(value),
    syp: (value: number) => t('price.syp', { n: new Intl.NumberFormat(tag.value, { maximumFractionDigits: 2 }).format(value) }),
    distance: (km: number) => km < 1 ? t('unit.near') : t('unit.km', { n: new Intl.NumberFormat(tag.value, { maximumFractionDigits: 0 }).format(km) }),
    due: (days: number) => days < 0 ? t('time.late', { n: -days }, -days) : days === 0 ? t('time.today') : t('time.in_days', { n: days }, days),
    join,
    area: (address: Address | null | undefined) => join([address?.governorate?.name, address?.city?.name, address?.district]),
    weekday: (day: number, length: 'long' | 'short' = 'long') => new Intl.DateTimeFormat(tag.value, { weekday: length }).format(new Date(Date.UTC(2024, 0, day, 12))),
  }
}
