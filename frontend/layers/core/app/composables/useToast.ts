export interface Toast { text: string, bad?: boolean, undo?: () => unknown }

const SECONDS = 6
let timer: ReturnType<typeof setTimeout> | undefined

export const useOpenToast = () => useState<Toast | null>('toast', () => shallowRef(null))

export function useToast() {
  const open = useOpenToast()
  const { t, te } = useI18n()

  function say(text: string | null | undefined, more: Omit<Toast, 'text'> = {}) {
    clearTimeout(timer)
    open.value = { text: text || t('common.done'), ...more }
    timer = setTimeout(() => open.value = null, SECONDS * 1000)
  }

  /** The server's own words when it has some, ours when it could not be reached. */
  function explain(error: unknown) {
    const failure = error instanceof ApiError ? error : new ApiError(0)
    const known = `errors.${failure.code}`
    const first = Object.values(failure.errors)[0]?.[0]
    say(first ?? (failure.message || t(te(known) ? known : 'errors.unknown')), { bad: true })
  }

  return { say, explain }
}
