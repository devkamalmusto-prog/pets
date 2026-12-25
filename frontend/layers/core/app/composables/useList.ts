import type { Endpoint, Query } from '#layers/core/shared/types/api'

export interface ListOptions {
  query?: () => Query
  when?: () => boolean
  client?: boolean
}

/** A list with previous and next pages. Works with the API's cursor lists and its page lists. */
export function useList<T>(to: () => Endpoint<T[]>, options: ListOptions = {}) {
  const position = shallowRef<Query>({})
  const filters = computed(() => JSON.stringify([to().path, options.query?.() ?? {}]))
  watch(filters, () => position.value = {}, { flush: 'sync' })

  const { data, meta, ...state } = useQuery<T[]>(to, { ...options, query: () => ({ ...options.query?.(), ...position.value }) })

  const next = computed<Query | null>(() => meta.value.next_cursor
    ? { cursor: meta.value.next_cursor }
    : meta.value.has_more ? { page: (meta.value.page ?? 1) + 1 } : null)
  const previous = computed<Query | null>(() => meta.value.prev_cursor
    ? { cursor: meta.value.prev_cursor }
    : (meta.value.page ?? 1) > 1 ? { page: meta.value.page! - 1 } : null)

  function open(target: Query | null) {
    if (target) position.value = target
  }

  return {
    ...state,
    meta,
    items: computed<T[]>(() => data.value ?? []),
    empty: computed(() => data.value !== null && data.value.length === 0),
    pager: reactive({ hasNext: computed(() => !!next.value), hasPrevious: computed(() => !!previous.value), next: () => open(next.value), previous: () => open(previous.value) }),
  }
}
