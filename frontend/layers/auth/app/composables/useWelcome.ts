import type { Account } from '#layers/core/shared/types/people'

/** Where a person lands after signing in: the page they came from, or the start of their own area. */
export function useWelcome() {
  const route = useRoute()
  const localePath = useLocalePath()
  const { set, can } = useSession()

  return async (account: Account) => {
    set(account)
    const next = String(route.query.next ?? '')
    // Only addresses inside this site; "//other.site" is not one of them.
    if (/^\/(?![/\\])/.test(next)) return navigateTo(next)
    if (!account.verified) return navigateTo(localePath('/verify'))
    return navigateTo(localePath(can('admin.view') ? '/admin' : can('medical.sign') ? '/vet' : '/app'))
  }
}
