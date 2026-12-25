import type { Setup } from '#layers/core/shared/types/setup'
import { NO_SETUP } from '#layers/core/shared/utils/setup'

/** How long a change in the admin area may take to reach pages drawn by another web server. */
const FRESH = 3000
const kept = new Map<string, { at: number, setup: Setup }>()
const asking = new Map<string, Promise<Setup>>()

function ask(locale: string): Promise<Setup> {
  const running = asking.get(locale)
  if (running) return running

  const request = $fetch<{ data: Setup }>(`${useRuntimeConfig().apiUrl}/public/setup`, { headers: { 'Accept': 'application/json', 'Accept-Language': locale }, retry: 0, timeout: 5000 })
    .then(({ data }) => data)
    // Without an answer the site keeps what it knew last, or how it was designed.
    .catch(() => kept.get(locale)?.setup ?? NO_SETUP)
    .then((setup) => {
      kept.set(locale, { at: Date.now(), setup })
      return setup
    })
    .finally(() => asking.delete(locale))
  asking.set(locale, request)
  return request
}

/** What the team chose. Held in memory, and asked again in the background while pages keep flowing. */
export function readSetup(locale: string): Setup | Promise<Setup> {
  const known = kept.get(locale)
  if (!known) return ask(locale)
  if (Date.now() - known.at > FRESH) void ask(locale)
  return known.setup
}

export const forgetSetup = () => kept.clear()
