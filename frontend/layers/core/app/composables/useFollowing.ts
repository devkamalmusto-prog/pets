import type { Following, FollowTarget } from '#layers/core/shared/types/people'

/** Whom the reader follows. One request serves every button on every page. */
export function useFollowing() {
  const following = useState<Following | null>('following', () => null)
  const { me } = useSession()
  const api = useApi()

  async function load() {
    if (!me.value || following.value) return
    following.value = {}
    following.value = await api.get(communityApi.following).then(answer => answer.data).catch(() => ({}))
  }

  async function toggle(type: FollowTarget, id: string) {
    const { data } = await api.send('post', communityApi.follow, { type, id })
    const others = (following.value?.[type] ?? []).filter(one => one !== id)
    following.value = { ...following.value, [type]: data.following ? [...others, id] : others }
    return data.following
  }

  onMounted(() => watch(me, () => me.value ? load() : following.value = null, { immediate: true }))

  return { follows: (type: FollowTarget, id: string) => !!following.value?.[type]?.includes(id), toggle }
}
