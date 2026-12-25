/** Everything on the platform happens in Syria, so its days and hours are Syria's, wherever the reader is. */
export const TIME_ZONE = 'Asia/Damascus'
const OFFSET = '+03:00'
const HOURS = 3 * 3_600_000

const clock = (moment: number) => new Date(moment + HOURS).toISOString()

/** Today, or a day near it, as the API and date inputs write it. */
export const dayFrom = (offset = 0) => clock(Date.now() + offset * 86_400_000).slice(0, 10)

/** The current minute for date and time inputs, which know no time zone. */
export const minuteNow = () => clock(Date.now()).slice(0, 16)

/** A moment from the API in the form a date and time input understands, and back. */
export const toMinute = (value: string | null | undefined) => value ? clock(new Date(value).getTime()).slice(0, 16) : ''
export const fromMinute = (value: string | null | undefined) => value ? `${value.slice(0, 16)}:00${OFFSET}` : null
