/** The practice of the open page, and what the reader may do there. The menus follow it. */
export function useDesk() {
  const id = String(useRoute().params.desk)
  const query = useQuery(() => deskApi.one(id), { client: true, vital: true })
  const duties = useDuties()
  watch(query.data, now => now && (duties.value = { ...duties.value, [id]: now.abilities }), { immediate: true })

  return { id, ...query }
}
