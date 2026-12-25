/** The open tab lives in the address, so it can be shared and survives a reload. */
export function useTab<T extends string>(tabs: () => readonly T[], name = 'tab') {
  const route = useRoute()
  const router = useRouter()

  return computed<T>({
    get: () => tabs().find(tab => tab === route.query[name]) ?? tabs()[0]!,
    set: tab => void router.replace({ query: { ...route.query, [name]: tab === tabs()[0] ? undefined : tab } }),
  })
}
