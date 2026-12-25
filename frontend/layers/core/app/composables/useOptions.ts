import type { Option } from '#layers/core/shared/types/api'

const lists = new Map<string, Promise<Option[]>>()

/** Rows of a managed list for a drop-down. Each list travels once per visit and language. */
export function useOptions(list: () => string | null, parent: () => string | null | undefined = () => null) {
  const api = useApi()
  const { locale } = useI18n()
  const options = shallowRef<Option[]>([])
  const loading = ref(false)

  async function load() {
    const name = list()
    if (!name) return
    const under = parent()
    const key = [locale.value, name, under].join('|')
    if (!lists.has(key)) lists.set(key, api.get(endpoint<Option[]>(`public/options/${name}`), { parent: under }).then(answer => answer.data))
    loading.value = true
    try {
      const rows = await lists.get(key)!
      if (key === [locale.value, list(), parent()].join('|')) options.value = rows
    }
    catch {
      lists.delete(key)
    }
    finally {
      loading.value = false
    }
  }

  onMounted(() => watch([list, parent, locale], load, { immediate: true }))

  return { options, loading, labelOf: (value: string | null | undefined) => options.value.find(option => option.value === value)?.label }
}
