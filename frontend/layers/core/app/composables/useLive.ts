import type { LiveEvents } from '#layers/core/shared/types/chat'

type Listener = (data: never) => void

const listeners = new Map<string, Set<Listener>>()
let line: LiveLine | null = null
let person: string | null = null

const proof = endpoint<null>('live/auth')

/** What happens to this person right now, wherever in the platform they are. */
export function useLive() {
  const { $setup } = useNuxtApp()
  const { me } = useSession()
  /** Pages that show changing things ask again by themselves while the line is down. */
  const isOpen = useState('live', () => false)

  function hear(event: string, data: unknown) {
    listeners.get(event)?.forEach(listener => listener(data as never))
  }

  /** Opens the line for whoever is signed in, and closes it when they leave. */
  function follow() {
    const now = me.value?.id ?? null
    if (now === person) return
    line?.close()
    line = null
    person = now
    isOpen.value = false
    const address = $setup.value.live
    if (!now || !address) return
    const channel = `private-person.${now}`
    line = openLine({
      address,
      channel,
      hear,
      state: open => isOpen.value = open,
      prove: async socketId => (await $fetch<{ auth: string }>(`/api/${proof.path}`, { method: 'POST', body: { socket_id: socketId, channel_name: channel } })).auth,
    })
  }

  /** Listens while the asking part of the page is open. */
  function on<E extends keyof LiveEvents>(event: E, listener: (data: LiveEvents[E]) => void) {
    onMounted(() => listeners.set(event, (listeners.get(event) ?? new Set()).add(listener as Listener)))
    onBeforeUnmount(() => listeners.get(event)?.delete(listener as Listener))
  }

  return { isOpen: readonly(isOpen), follow, on }
}
