/** Arabic counts: one, two, few (3 to 10), many. */
function arabic(count: number) {
  const tail = count % 100
  if (count === 1) return 0
  if (count === 2) return 1
  return tail >= 3 && tail <= 10 ? 2 : 3
}

export default defineI18nConfig(() => ({
  legacy: false,
  fallbackLocale: 'ar',
  pluralRules: { ar: arabic },
}))
