/** Runs an action that needs an account, or sends the visitor to sign in and back. */
export function useSignedIn() {
  const { me } = useSession()
  const route = useRoute()
  const localePath = useLocalePath()

  return (action: () => unknown) => me.value
    ? action()
    : navigateTo({ path: localePath('/login'), query: { next: route.fullPath } })
}
