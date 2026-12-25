import type { Endpoint, Envelope } from '#layers/core/shared/types/api'
import type { Method } from './useApi'
import type { Question } from './useConfirm'

interface Act<T> {
  method: Exclude<Method, 'get'>
  to: Endpoint<T>
  body?: unknown
  ask: Question
  undo?: () => unknown
}

/** One change that is not a form: ask, send, say what happened. Returns null when nothing changed. */
export function useAct() {
  const api = useApi()
  const confirm = useConfirm()
  const { say, explain } = useToast()

  return async <T>({ method, to, body, ask, undo }: Act<T>): Promise<Envelope<T> | null> => {
    let answer: Envelope<T> | null = null
    await confirm(ask, async () => {
      try {
        answer = await api.send(method, to, body)
        say(answer.message, { undo })
      }
      catch (error) {
        explain(error)
      }
    })
    return answer
  }
}
