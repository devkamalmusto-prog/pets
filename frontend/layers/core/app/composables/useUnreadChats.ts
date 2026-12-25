/** How many conversations hold something new. */
export function useUnreadChats() {
  const count = useState('unread-chats', () => 0)
  const { signedIn, can } = useSession()
  const api = useApi()

  async function load() {
    count.value = signedIn.value && can('community.write') ? (await api.get(chatApi.unread).catch(() => null))?.data.unread ?? 0 : 0
  }

  return { count: readonly(count), load }
}
