/** How long a post stays in view before it counts as seen. */
const LOOK = 1200
const EVERY = 4000

/** Tells the feed which posts were looked at, a few at a time, so the next visit opens with new ones. */
export function useSeenPosts(root: Ref<HTMLElement | null>, items: Ref<unknown[]>) {
  const { me } = useSession()
  const api = useApi()
  const told = new Set<string>()
  const looking = new Map<string, ReturnType<typeof setTimeout>>()
  const waiting: string[] = []
  let timer: ReturnType<typeof setTimeout> | undefined

  function send() {
    timer = undefined
    if (waiting.length && me.value) void api.send('post', communityApi.seen, { ids: waiting.splice(0) }).catch(() => {})
  }
  function look(id: string) {
    told.add(id)
    waiting.push(id)
    timer ??= setTimeout(send, EVERY)
  }

  let watcher: IntersectionObserver | undefined
  onMounted(() => {
    watcher = new IntersectionObserver(entries => entries.forEach(({ target, isIntersecting }) => {
      const id = (target as HTMLElement).dataset.post
      if (!id || told.has(id)) return
      clearTimeout(looking.get(id))
      if (isIntersecting) looking.set(id, setTimeout(() => look(id), LOOK))
    }), { threshold: 0.6 })
    watch([root, items], () => {
      watcher!.disconnect()
      for (const row of root.value?.children ?? []) watcher!.observe(row)
    }, { immediate: true, flush: 'post' })
  })
  onBeforeUnmount(() => {
    watcher?.disconnect()
    looking.forEach(clearTimeout)
    clearTimeout(timer)
    send()
  })
}
