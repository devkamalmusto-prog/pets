/** Today, or a day near it, as the API and date inputs write it. */
export function dayFrom(offset = 0) {
  const day = new Date()
  day.setDate(day.getDate() + offset)
  return [day.getFullYear(), day.getMonth() + 1, day.getDate()].map(part => String(part).padStart(2, '0')).join('-')
}

/** The current minute for date and time inputs, which know no time zone. */
export const minuteNow = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60_000).toISOString().slice(0, 16)
