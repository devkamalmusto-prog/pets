import type { Endpoint, Envelope, Meta, Query } from '#layers/core/shared/types/api'

/** Answers seen in this visit. A screen opens with the last one at once, then refreshes it. */
const seen = new Map<string, Envelope<unknown>>()
const MAX_SEEN = 120

function remember(key: string, answer: Envelope<unknown>) {
  if (import.meta.server) return
  seen.delete(key)
  seen.set(key, answer)
  if (seen.size > MAX_SEEN) seen.delete(seen.keys().next().value!)
}

export const forgetAnswers = () => seen.clear()

export interface QueryOptions {
  query?: () => Query
  /** Skip the request while this is false. */
  when?: () => boolean
  /** Read in the browser only, for example because it depends on who is signed in. */
  client?: boolean
  /** The page is about this one thing: when it does not exist, neither does the page. */
  vital?: boolean
  /** The answer is the same for everyone and seldom changes, such as the plans. */
  same?: boolean
}

/** Reads one address and keeps it fresh when the address, the filters or the language change. */
export function useQuery<T>(to: () => Endpoint<T>, options: QueryOptions = {}) {
  const app = useNuxtApp()
  const api = useApi()
  const { locale } = useI18n()
  const enabled = () => options.when?.() ?? true
  const key = computed(() => [locale.value, to().path, JSON.stringify(options.query?.() ?? {}), enabled()].join('|'))

  const { data: answer, status, error, refresh } = useAsyncData(key, async () => {
    if (!enabled()) return null
    const current = key.value
    const fresh = await api.get(to(), options.query?.()).catch((failure: ApiError) => {
      if (options.vital && failure.status === 404) app.runWithContext(() => showError({ statusCode: 404 }))
      throw failure
    })
    remember(current, fresh)
    return fresh
  }, {
    default: () => (seen.get(key.value) ?? null) as Envelope<T> | null,
    deep: false,
    server: !options.client,
    lazy: import.meta.client,
  })

  // The first page may be a kept copy, drawn a while ago for nobody in particular. A signed-in reader gets their own answer right after.
  if (import.meta.client && app.isHydrating && !options.client && !options.same) {
    const { me } = useSession()
    onMounted(() => watch(me, now => now && refresh(), { once: true, immediate: !!me.value }))
  }

  const data = computed(() => (answer.value?.data ?? null) as T | null)
  return {
    data,
    meta: computed<Meta>(() => answer.value?.meta ?? {}),
    /** True only while there is nothing to show yet. */
    loading: computed(() => data.value === null && enabled() && (status.value === 'pending' || status.value === 'idle')),
    busy: computed(() => status.value === 'pending'),
    error: computed(() => error.value as ApiError | undefined),
    refresh: () => refresh(),
  }
}
