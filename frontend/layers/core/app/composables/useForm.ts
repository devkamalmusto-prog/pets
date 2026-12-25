import type { InjectionKey } from 'vue'
import type { Endpoint, Envelope } from '#layers/core/shared/types/api'
import type { Method } from './useApi'
import type { Question } from './useConfirm'

export type FieldState = 'idle' | 'wait' | 'ok' | 'bad'
export interface FieldStatus { state: FieldState, message: string }

const TYPING_PAUSE = 700

export interface FormOptions<T extends object, R> {
  to: () => Endpoint<R>
  method?: Exclude<Method, 'get'>
  initial: () => T
  /** Fields that must be filled before the button opens. */
  required?: (keyof T & string)[]
  /** Last change to what is sent. */
  shape?: (values: T) => object
}

export interface Form {
  values: Record<string, unknown>
  status: (name: string) => FieldStatus
  isRequired: (name: string) => boolean
  change: (name: string, value: unknown) => void
  leave: (name: string) => void
}

export const FORM: InjectionKey<Form> = Symbol('form')

const isEmpty = (value: unknown) => value === null || value === undefined || (typeof value === 'string' && value.trim() === '') || (Array.isArray(value) && value.length === 0)

/** Forms of the whole platform: each field is checked by its own request while the person fills it. */
export function useForm<T extends object, R = unknown>(options: FormOptions<T, R>) {
  const api = useApi()
  const confirm = useConfirm()
  const { say, explain } = useToast()
  const { t } = useI18n()

  const values = reactive(options.initial()) as Record<string, unknown>
  const statuses = reactive<Record<string, FieldStatus>>({})
  const saved = ref(JSON.stringify(values))
  const checked = new Map<string, string>()
  const timers = new Map<string, ReturnType<typeof setTimeout>>()
  const required = new Set<string>(options.required ?? [])

  const method = options.method ?? 'post'
  const body = () => {
    const filled = Object.fromEntries(Object.entries(toRaw(values)).map(([name, value]) => [name, isEmpty(value) && !Array.isArray(value) ? null : value]))
    return options.shape ? options.shape(filled as T) : filled
  }
  const set = (name: string, state: FieldState, message = '') => statuses[name] = { state, message }

  async function check(name: string) {
    clearTimeout(timers.get(name))
    const now = JSON.stringify(values[name] ?? null)
    if (checked.get(name) === now) return
    if (isEmpty(values[name]) && !required.has(name)) return void set(name, 'idle')

    checked.set(name, now)
    if (statuses[name]?.state !== 'bad') set(name, 'wait')
    try {
      await api.check(method, options.to(), body(), name)
      if (checked.get(name) === now) set(name, 'ok')
    }
    catch (error) {
      if (checked.get(name) !== now) return
      const message = error instanceof ApiError ? error.of(name) : undefined
      if (message) return void set(name, 'bad', message)
      // Another field failed, or the server could not be asked: this one is not to blame.
      set(name, error instanceof ApiError && error.status === 422 ? 'ok' : 'idle')
    }
  }

  function change(name: string, value: unknown) {
    values[name] = value
    checked.delete(name)
    if (statuses[name]?.state !== 'bad') set(name, 'idle')
    clearTimeout(timers.get(name))
    timers.set(name, setTimeout(() => check(name), TYPING_PAUSE))
  }

  function reset(next: T = options.initial()) {
    timers.forEach(clearTimeout)
    checked.clear()
    Object.keys(statuses).forEach(name => set(name, 'idle'))
    Object.assign(values, next)
    saved.value = JSON.stringify(values)
  }

  /** Marks what the server refused. Returns false when the problem belongs to no field. */
  function refuse(error: unknown) {
    if (!(error instanceof ApiError) || error.status !== 422) return false
    const names = new Set(Object.keys(error.errors).map(key => key.split('.')[0]!))
    names.forEach(name => set(name, 'bad', error.of(name)))
    return names.size > 0
  }

  const busy = ref(false)
  /** Why the last attempt failed, for screens that offer a way forward. */
  const refusal = shallowRef<ApiError | null>(null)
  async function submit(ask: Question | null, silent = false): Promise<Envelope<R> | null> {
    let answer: Envelope<R> | null = null
    const run = async () => {
      busy.value = true
      refusal.value = null
      try {
        answer = await api.send(method, options.to(), body())
        saved.value = JSON.stringify(values)
        if (!silent) say(answer.message)
      }
      catch (error) {
        refusal.value = error instanceof ApiError ? error : null
        refuse(error)
        explain(error)
      }
      finally {
        busy.value = false
      }
    }
    await (ask ? confirm(ask, run) : run())
    return answer
  }

  onScopeDispose(() => timers.forEach(clearTimeout))

  const filled = (names: Iterable<string>) => [...names].every(name => !isEmpty(values[name]) && statuses[name]?.state !== 'bad')
  const form: Form = {
    values,
    isRequired: name => required.has(name),
    change,
    leave: name => void check(name),
    status: (name) => {
      const status = statuses[name] ?? { state: 'idle', message: '' }
      return status.state === 'wait' ? { ...status, message: t('form.checking') } : status
    },
  }

  return {
    ...form,
    values: values as T,
    busy,
    refusal,
    dirty: computed(() => JSON.stringify(values) !== saved.value),
    /** Whether the button may open. A running check never closes it. */
    ready: computed(() => filled(required) && Object.values(statuses).every(status => status.state !== 'bad')),
    /** The same question for one step of a longer form. */
    stepReady: (names: string[]) => filled(names.filter(name => required.has(name))) && names.every(name => statuses[name]?.state !== 'bad'),
    require: (name: string, on: boolean) => void (on ? required.add(name) : required.delete(name)),
    submit,
    reset,
  }
}
