import type { LiveAddress } from '#layers/core/shared/types/setup'

interface Packet { event: string, channel?: string, data?: string | object }

export interface LiveLine { close: () => void }

interface LineOptions {
  address: LiveAddress
  channel: string
  /** Asks the platform for the proof that this person may listen to the channel. */
  prove: (socketId: string) => Promise<string>
  hear: (event: string, data: unknown) => void
  /** Told whenever the line opens or breaks. */
  state: (open: boolean) => void
}

const LONGEST_WAIT = 30_000

/** Where the live server answers, seen from this page. */
export function liveUrl({ key, host, port, secure }: LiveAddress, page: Pick<Location, 'hostname' | 'protocol' | 'port'>) {
  const safe = secure ?? page.protocol === 'https:'
  const door = port ?? (host ? '' : page.port)
  return `${safe ? 'wss' : 'ws'}://${host ?? page.hostname}${door ? `:${door}` : ''}/app/${key}?protocol=7&client=pety&version=1`
}

/** One line to the live server, in the language it speaks. It comes back by itself after a break. */
export function openLine({ address, channel, prove, hear, state }: LineOptions): LiveLine {
  let socket: WebSocket | null = null
  let timer: ReturnType<typeof setTimeout> | undefined
  let tries = 0
  let closed = false

  const say = (event: string, data: object = {}) => socket?.send(JSON.stringify({ event, data }))

  async function join(socketId: string) {
    try {
      say('pusher:subscribe', { channel, auth: await prove(socketId) })
    }
    catch {
      socket?.close()
    }
  }

  function receive(text: string) {
    const { event, data } = JSON.parse(text) as Packet
    const content = typeof data === 'string' ? JSON.parse(data || '{}') as unknown : data
    if (event === 'pusher:ping') return say('pusher:pong')
    if (event === 'pusher:connection_established') return void join((content as { socket_id: string }).socket_id)
    if (event === 'pusher_internal:subscription_succeeded') {
      tries = 0
      return state(true)
    }
    if (!event.startsWith('pusher')) hear(event, content)
  }

  function connect() {
    if (closed) return
    socket = new WebSocket(liveUrl(address, location))
    socket.onmessage = ({ data }) => receive(String(data))
    socket.onclose = () => {
      state(false)
      if (!closed) timer = setTimeout(connect, Math.min(LONGEST_WAIT, 1000 * 2 ** tries++))
    }
  }

  connect()
  return {
    close() {
      closed = true
      clearTimeout(timer)
      socket?.close()
    },
  }
}
