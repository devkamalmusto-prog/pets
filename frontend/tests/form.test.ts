import * as vue from 'vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from '../layers/core/app/utils/api-error'

const api = { check: vi.fn(), send: vi.fn() }
const confirm = vi.fn(async (_question: unknown, run: () => Promise<void>) => run())
const toast = { say: vi.fn(), explain: vi.fn() }
const refused = (field: string, message: string) => new ApiError(422, { errors: { [field]: [message] } })

/** The names Nuxt imports by itself. */
for (const name of ['reactive', 'ref', 'shallowRef', 'computed', 'toRaw'] as const) vi.stubGlobal(name, vue[name])
vi.stubGlobal('onScopeDispose', () => {})
vi.stubGlobal('ApiError', ApiError)
vi.stubGlobal('useApi', () => api)
vi.stubGlobal('useConfirm', () => confirm)
vi.stubGlobal('useToast', () => toast)
vi.stubGlobal('useI18n', () => ({ t: (key: string) => key }))
const { useForm } = await import('../layers/core/app/composables/useForm')

const make = () => useForm({ to: () => ({ path: 'things' }), initial: () => ({ name: '', phone: '' }), required: ['name'] })

describe('a form', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => {
    vi.useRealTimers()
    vi.clearAllMocks()
  })

  it('checks one field by its own request after the typing stops', async () => {
    const form = make()
    form.change('name', 'Lu')
    form.change('name', 'Luna')
    expect(api.check).not.toHaveBeenCalled()
    await vi.runAllTimersAsync()
    expect(api.check).toHaveBeenCalledTimes(1)
    expect(api.check).toHaveBeenCalledWith('post', { path: 'things' }, { name: 'Luna', phone: null }, 'name')
    expect(form.status('name').state).toBe('ok')
  })

  it('shows the server’s message under the field and keeps the button closed', async () => {
    api.check.mockRejectedValueOnce(refused('name', 'taken'))
    const form = make()
    form.change('name', 'Luna')
    await vi.runAllTimersAsync()
    expect(form.status('name')).toEqual({ state: 'bad', message: 'taken' })
    expect(form.ready.value).toBe(false)
  })

  it('does not ask about an empty optional field, but does about a required one', async () => {
    const form = make()
    form.leave('phone')
    form.leave('name')
    await vi.runAllTimersAsync()
    expect(api.check.mock.calls.map(call => call[3])).toEqual(['name'])
  })

  it('sends nothing before the person confirms', async () => {
    confirm.mockImplementationOnce(async () => {})
    const form = make()
    form.change('name', 'Luna')
    expect(await form.submit({ title: 'Save?' })).toBeNull()
    expect(api.send).not.toHaveBeenCalled()
  })

  it('marks what the server refused on saving', async () => {
    api.send.mockRejectedValueOnce(refused('phone', 'wrong'))
    const form = make()
    form.change('name', 'Luna')
    expect(await form.submit(null)).toBeNull()
    expect(form.status('phone')).toEqual({ state: 'bad', message: 'wrong' })
    expect(form.refusal.value?.status).toBe(422)
  })

  it('opens the button once everything required is filled', () => {
    const form = make()
    expect(form.ready.value).toBe(false)
    form.change('name', 'Luna')
    expect(form.ready.value).toBe(true)
  })
})
