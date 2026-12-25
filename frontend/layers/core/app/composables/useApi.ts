import type { Endpoint, Envelope, Query } from '#layers/core/shared/types/api'
import { FetchError } from 'ofetch'

export type Method = 'get' | 'post' | 'put' | 'patch' | 'delete'

export interface CallOptions {
  query?: Query
  body?: unknown
  /** Check one field only and change nothing. */
  liveField?: string
}

const clean = (query: Query = {}) => Object.fromEntries(Object.entries(query)
  .filter(([, value]) => value !== null && value !== undefined && value !== '' && value !== false)
  .map(([name, value]) => [name, value === true ? 1 : value]))

/** The only way any screen talks to the API. */
export function useApi() {
  const app = useNuxtApp()
  const fetcher = useRequestFetch()

  async function call<T>(method: Method, to: Endpoint<T>, options: CallOptions = {}): Promise<Envelope<T>> {
    const live: Record<string, string> = options.liveField ? { 'Precognition': 'true', 'Precognition-Validate-Only': options.liveField } : {}
    try {
      return await fetcher(`/api/${to.path}`, {
        method: method.toUpperCase() as 'GET',
        query: clean(options.query),
        body: options.body as Record<string, unknown> | undefined,
        headers: { 'Accept-Language': app.$i18n.locale.value, ...live },
        retry: method === 'get' ? 1 : 0,
      }) as Envelope<T>
    }
    catch (error) {
      const failure = new ApiError(error instanceof FetchError ? error.status ?? 0 : 0, error instanceof FetchError ? error.data : null)
      if (failure.status === 401 && import.meta.client) await app.runWithContext(() => useSession().expire())
      throw failure
    }
  }

  return {
    get: <T>(to: Endpoint<T>, query?: Query) => call('get', to, { query }),
    send: <T>(method: Exclude<Method, 'get'>, to: Endpoint<T>, body?: unknown) => call(method, to, { body }),
    check: (method: Exclude<Method, 'get'>, to: Endpoint<unknown>, body: unknown, field: string) => call(method, to, { body, liveField: field }),
  }
}
