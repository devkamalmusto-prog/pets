import type { Address } from '#layers/core/shared/types/api'

const DAY = 86_400_000
const STEPS: [Intl.RelativeTimeFormatUnit, number][] = [['year', 365 * DAY], ['month', 30 * DAY], ['week', 7 * DAY], ['day', DAY], ['hour', DAY / 24], ['minute', DAY / 1440]]

/** Dates, ages, numbers and places in the reader's language, with the same digits everywhere. */
export function useFormat() {
  const { locale, t } = useI18n()
  const tag = computed(() => locale.value === 'ar' ? 'ar-SY-u-nu-latn' : 'en-GB')
  /** A plain date must not shift with the time zone. */
  const parse = (value: string) => new Date(value.length === 10 ? `${value}T00:00:00` : value.replace(' ', 'T').replace(/\+00$/, 'Z'))

  const date = (value: string | null | undefined, style: 'medium' | 'long' = 'long') =>
    value ? new Intl.DateTimeFormat(tag.value, { day: 'numeric', month: style === 'long' ? 'long' : 'short', year: 'numeric' }).format(parse(value)) : ''

  function ago(value: string) {
    const distance = parse(value).getTime() - Date.now()
    const [unit, size] = STEPS.find(([, step]) => Math.abs(distance) >= step) ?? ['minute', DAY / 1440]
    return Math.abs(distance) < DAY / 1440 ? t('time.now') : new Intl.RelativeTimeFormat(tag.value, { numeric: 'auto' }).format(Math.round(distance / size), unit)
  }

  function age(birth: string | null | undefined, estimated = false) {
    if (!birth) return t('pet.unknown')
    const born = parse(birth), now = new Date()
    const months = Math.max(0, (now.getFullYear() - born.getFullYear()) * 12 + now.getMonth() - born.getMonth() - (now.getDate() < born.getDate() ? 1 : 0))
    const text = months >= 12 ? t('time.years', { n: Math.floor(months / 12) }, Math.floor(months / 12)) : months ? t('time.months', { n: months }, months) : t('time.newborn')
    return estimated ? t('time.about', { age: text }) : text
  }

  return {
    date,
    ago,
    age,
    time: (value: string) => new Intl.DateTimeFormat(tag.value, { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' }).format(parse(value)),
    number: (value: number, digits = 1) => new Intl.NumberFormat(tag.value, { maximumFractionDigits: digits }).format(value),
    weight: (value: number | null | undefined) => value ? t('unit.kg', { n: new Intl.NumberFormat(tag.value, { maximumFractionDigits: 2 }).format(value) }) : t('pet.unknown'),
    distance: (km: number) => km < 1 ? t('unit.near') : t('unit.km', { n: new Intl.NumberFormat(tag.value, { maximumFractionDigits: 0 }).format(km) }),
    due: (days: number) => days < 0 ? t('time.late', { n: -days }, -days) : days === 0 ? t('time.today') : t('time.in_days', { n: days }, days),
    area: (address: Address | null | undefined) => [address?.governorate?.name, address?.city?.name, address?.district].filter(Boolean).join(locale.value === 'ar' ? '، ' : ', '),
    weekday: (day: number) => new Intl.DateTimeFormat(tag.value, { weekday: 'long' }).format(new Date(Date.UTC(2024, 0, day, 12))),
  }
}
