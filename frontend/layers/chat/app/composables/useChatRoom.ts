import type { Message, MessageLink, Sticker } from '#layers/core/shared/types/chat'
import type { Media } from '#layers/core/shared/types/api'

/** A message on screen. Before the server has it, it waits or has failed. */
export type Shown = Message & { state?: 'wait' | 'failed' }

export interface Draft {
  body?: string
  sticker?: Sticker
  photos?: Media[]
  link?: MessageLink
  replyTo?: Shown | null
}

const PAGE = 30
const ASK_AGAIN = 5000
const TYPING_SHOWN = 4000
const TYPING_SENT = 3000

/** One open conversation: its messages, what arrives live, and what is on its way out. */
export function useChatRoom(id: string) {
  const api = useApi()
  const live = useLive()
  const chats = useUnreadChats()
  const { me } = useSession()
  const { explain } = useToast()

  const room = useQuery(() => chatApi.one(id), { client: true, vital: true })
  const rows = shallowRef<Shown[]>([])
  const older = ref<string | null>(null)
  const loading = ref(true)
  const error = shallowRef<ApiError>()
  const typing = ref(false)
  const seenAt = ref<string | null>(null)
  watch(() => room.data.value?.seen_at, at => seenAt.value = at ?? null, { immediate: true })

  const asPlace = computed(() => !!room.data.value?.as_place)
  /** In the name of a place, colleagues write on the same side. */
  const isMine = (message: Message) => asPlace.value ? message.for_place : message.sender.id === me.value?.id

  /** Keeps one row per message, in the order it was written. */
  function put(messages: Shown[]) {
    const byKey = new Map(rows.value.map(row => [row.key, row]))
    messages.forEach(message => byKey.set(message.key, message))
    // Ids grow with time. What is still on its way out stays at the end.
    rows.value = [...byKey.values()].sort((a, b) => Number(!!a.state) - Number(!!b.state) || (a.id < b.id ? -1 : 1))
  }

  async function read() {
    if (document.hidden) return
    await api.send('post', chatApi.read(id)).catch(() => null)
    void chats.load()
  }

  async function open() {
    loading.value = true
    error.value = undefined
    try {
      const { data, meta } = await api.get(chatApi.messages(id), { per_page: PAGE })
      older.value = meta.next_cursor ?? null
      put(data)
      void read()
    }
    catch (failure) {
      error.value = failure as ApiError
    }
    finally {
      loading.value = false
    }
  }

  async function more() {
    if (!older.value) return
    const cursor = older.value
    older.value = null
    try {
      const { data, meta } = await api.get(chatApi.messages(id), { per_page: PAGE, cursor })
      put(data)
      older.value = meta.next_cursor ?? null
    }
    catch (failure) {
      older.value = cursor
      explain(failure)
    }
  }

  /** What was written while the line was down. */
  async function catchUp() {
    const last = rows.value.findLast(row => !row.state)
    if (!last) return loading.value ? undefined : open()
    const { data } = await api.get(chatApi.messages(id), { after: last.id }).catch(() => ({ data: [] as Message[] }))
    if (!data.length) return
    put(data)
    void read()
  }

  async function deliver(row: Shown) {
    put([{ ...row, state: 'wait' }])
    try {
      const { data } = await api.send('post', chatApi.send(id), {
        key: row.key,
        body: row.body,
        sticker_id: row.sticker?.id,
        attachments: row.photos.map(photo => photo.id),
        link: row.link,
        reply_to_id: row.reply_to?.id,
      })
      put([data])
    }
    catch (failure) {
      put([{ ...row, state: 'failed' }])
      explain(failure)
    }
  }

  function send({ body, sticker, photos = [], link, replyTo }: Draft) {
    const key = crypto.randomUUID()
    const { id: person, name, slug, avatar } = me.value!
    return deliver({
      id: `~${Date.now()}`,
      key,
      sender: { id: person, name, slug, avatar: avatar as Media | null },
      for_place: asPlace.value,
      body: body?.trim() || null,
      sticker: sticker ?? null,
      photos,
      link: link ?? null,
      reply_to: replyTo ? { id: replyTo.id, name: replyTo.sender.name, text: replyTo.body } : null,
      removed: false,
      created_at: new Date().toISOString(),
    })
  }

  const erase = (message: string) => put(rows.value.filter(row => row.id === message).map(row => ({ ...row, body: null, sticker: null, photos: [], link: null, reply_to: null, removed: true })))

  let told = 0
  /** Lets the other side know, at most once in a few seconds. */
  function type() {
    if (Date.now() - told < TYPING_SENT) return
    told = Date.now()
    void api.send('post', chatApi.typing(id)).catch(() => null)
  }

  live.on('message', ({ conversation_id, message }) => {
    if (conversation_id !== id) return
    put([message])
    typing.value = false
    void read()
  })
  live.on('message_removed', ({ conversation_id, id: message }) => conversation_id === id && erase(message))
  live.on('read', ({ conversation_id, at }) => conversation_id === id && (seenAt.value = at))
  let hush: ReturnType<typeof setTimeout>
  live.on('typing', ({ conversation_id }) => {
    if (conversation_id !== id) return
    typing.value = true
    clearTimeout(hush)
    hush = setTimeout(() => typing.value = false, TYPING_SHOWN)
  })

  // Without a line the page asks by itself, and once more each time the line comes back.
  let poll: ReturnType<typeof setInterval>
  watch(live.isOpen, on => on && void catchUp())
  const awake = () => !document.hidden && void catchUp()
  onMounted(() => {
    void open()
    poll = setInterval(() => !live.isOpen.value && awake(), ASK_AGAIN)
    document.addEventListener('visibilitychange', awake)
  })
  onBeforeUnmount(() => {
    clearInterval(poll)
    clearTimeout(hush)
    document.removeEventListener('visibilitychange', awake)
  })

  return { room, rows, loading, error, older: readonly(older), typing: readonly(typing), seenAt: readonly(seenAt), isMine, open, more, send, again: deliver, erase, type }
}
