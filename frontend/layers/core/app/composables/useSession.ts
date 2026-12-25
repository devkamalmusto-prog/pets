import type { Account, Permission } from '#layers/core/shared/types/people'

const api = {
  me: endpoint<Account>('me'),
  login: endpoint<{ user: Account }>('auth/login'),
  logout: endpoint<null>('auth/logout'),
}

/** Who is signed in. Known in the browser only, so cached pages never carry anyone's details. */
export function useSession() {
  const me = useState<Account | null>('me', () => null)
  const unread = useState('unread', () => 0)
  const ready = useState('session-ready', () => false)
  const http = useApi()
  const localePath = useLocalePath()

  const hasCookie = () => import.meta.client && document.cookie.includes('pety_in=1')

  /** Only a refusal signs a person out. When the server cannot be reached this fails, and the next page asks again. */
  async function load(force = false) {
    if (ready.value && !force) return me.value
    if (hasCookie()) {
      try {
        const answer = await http.get(api.me)
        me.value = answer.data
        unread.value = Number(answer.meta.unread ?? 0)
      }
      catch (error) {
        if (!(error instanceof ApiError) || error.status !== 401) throw error
        me.value = null
      }
    }
    ready.value = true
    return me.value
  }

  function forget() {
    me.value = null
    unread.value = 0
    forgetAnswers()
  }

  async function expire() {
    if (!me.value) return
    forget()
    await navigateTo({ path: localePath('/login'), query: { next: useRoute().fullPath } })
  }

  async function leave() {
    await http.send('post', api.logout).catch(() => null)
    forget()
    await navigateTo(localePath('/'))
  }

  return {
    me: readonly(me),
    unread,
    ready: readonly(ready),
    signedIn: computed(() => !!me.value),
    can: (permission: Permission) => !!me.value?.permissions.includes(permission),
    set: (account: Account) => {
      forgetAnswers()
      me.value = account
      ready.value = true
    },
    load,
    expire,
    leave,
  }
}
