/** The day a moment falls on, on the platform's clock. */
export const dayOf = (value: string) => new Intl.DateTimeFormat('en-CA', { timeZone: TIME_ZONE }).format(new Date(value))
