/** Leaves a finished form for the page it belongs to. The back button then skips the form. */
export function useLeave() {
  const localePath = useLocalePath()
  return (to: string) => navigateTo(localePath(to), { replace: true })
}
