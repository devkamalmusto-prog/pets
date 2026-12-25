import type { Query } from '#layers/core/shared/types/api'

/** Filters kept in the address, so any filtered list has a link of its own. */
export function useFilters<K extends string>(names: readonly K[]) {
  const route = useRoute()
  const router = useRouter()
  const filters = reactive(Object.fromEntries(names.map(name => [name, String(route.query[name] ?? '')]))) as Record<K, string>

  watch(filters, (now) => {
    const kept = Object.fromEntries(Object.entries(route.query).filter(([name]) => !names.includes(name as K)))
    const chosen = Object.fromEntries(Object.entries<string>(now).filter(([, value]) => value))
    void router.replace({ query: { ...kept, ...chosen } })
  })

  return {
    filters,
    query: (): Query => ({ ...filters }),
    active: computed(() => names.filter(name => filters[name]).length),
    clear: () => names.forEach(name => (filters as Record<string, string>)[name] = ''),
  }
}
